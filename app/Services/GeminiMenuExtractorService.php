<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use PhpOffice\PhpSpreadsheet\IOFactory;
use ZipArchive;

class GeminiMenuExtractorService
{
    private const MULTIMODAL_MIMES = [
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png'  => 'image/png',
        'webp' => 'image/webp',
        'gif'  => 'image/gif',
        'pdf'  => 'application/pdf',
    ];

    /**
     * Extract structured dish rows from an uploaded menu image, PDF, DOCX, TXT, or spreadsheet.
     *
     * @return array<int, array{name: string, price: float, food_type: string, gst_rate: float, is_raw_dish: bool}>
     */
    public function extractDishes(UploadedFile $file, string $categoryName = '', string $userHint = ''): array
    {
        $apiKey = trim((string) config('services.gemini.api_key'));
        $model = trim((string) config('services.gemini.model', 'gemini-3.5-flash-lite'));

        if ($apiKey === '') {
            throw new \RuntimeException('GEMINI_API_KEY is not configured in .env.');
        }

        $ext = strtolower((string) $file->getClientOriginalExtension());
        $parts = [
            ['text' => $this->buildPrompt($categoryName, $userHint)],
        ];

        if (isset(self::MULTIMODAL_MIMES[$ext])) {
            $rawBytes = file_get_contents($file->getRealPath());
            if ($rawBytes === false || $rawBytes === '') {
                throw new \RuntimeException('Unable to read the uploaded file.');
            }
            $parts[] = [
                'inline_data' => [
                    'mime_type' => self::MULTIMODAL_MIMES[$ext],
                    'data'      => base64_encode($rawBytes),
                ],
            ];
        } else {
            $extractedText = $this->extractTextFromDocument($file, $ext);
            if (trim($extractedText) === '') {
                throw new \RuntimeException('No readable text found in the uploaded document.');
            }
            $parts[] = [
                'text' => "MENU DOCUMENT CONTENT:\n" . $extractedText,
            ];
        }

        $endpoint = sprintf(
            'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent?key=%s',
            urlencode($model),
            urlencode($apiKey)
        );

        $response = Http::timeout(60)
            ->acceptJson()
            ->post($endpoint, [
                'contents' => [
                    ['parts' => $parts],
                ],
                'generationConfig' => [
                    'temperature'      => 0.1,
                    'responseMimeType' => 'application/json',
                    'responseSchema'   => [
                        'type'       => 'OBJECT',
                        'properties' => [
                            'dishes' => [
                                'type'  => 'ARRAY',
                                'items' => [
                                    'type'       => 'OBJECT',
                                    'properties' => [
                                        'name'        => ['type' => 'STRING'],
                                        'price'       => ['type' => 'NUMBER'],
                                        'food_type'   => ['type' => 'STRING', 'enum' => ['VEG', 'NON-VEG']],
                                        'gst_rate'    => ['type' => 'NUMBER'],
                                        'is_raw_dish' => ['type' => 'BOOLEAN'],
                                    ],
                                    'required' => ['name', 'price', 'food_type'],
                                ],
                            ],
                        ],
                        'required' => ['dishes'],
                    ],
                ],
            ]);

        if (!$response->successful()) {
            $errMsg = $response->json('error.message') ?? ('HTTP ' . $response->status());
            throw new \RuntimeException('Gemini API error: ' . $errMsg);
        }

        $rawJsonText = $response->json('candidates.0.content.parts.0.text');
        if (!is_string($rawJsonText) || trim($rawJsonText) === '') {
            throw new \RuntimeException('Gemini returned an empty response. Please try a clearer file.');
        }

        $decoded = json_decode($rawJsonText, true);
        if (!is_array($decoded)) {
            throw new \RuntimeException('Failed to parse Gemini JSON output.');
        }

        $rawDishes = $decoded['dishes'] ?? (array_is_list($decoded) ? $decoded : []);
        return $this->normalizeDishes($rawDishes);
    }

    private function buildPrompt(string $categoryName, string $userHint): string
    {
        $catContext = $categoryName !== ''
            ? "Target menu category: \"{$categoryName}\"."
            : 'Target menu category: General Food Items.';

        $hintBlock = trim($userHint) !== ''
            ? "\nAdditional user instructions: " . trim($userHint)
            : '';

        return <<<PROMPT
You are a restaurant menu data extractor. Extract all food dishes/items from the provided menu image, PDF, or document.
{$catContext}{$hintBlock}

Rules:
1. Extract every distinct dish with its clean dish name and numeric price (strip currency symbols like ₹, Rs, $).
2. If a dish has multiple sizes/variants on the same line (e.g. Half 120 / Full 220), create separate entries like "Dish Name (Half)" with 120 and "Dish Name (Full)" with 220.
3. Determine food_type accurately (MUST be "VEG" or "NON-VEG"):
   - "VEG" for vegetarian dishes or green dot indicators.
   - "NON-VEG" for chicken, mutton, fish, prawns, meat, egg dishes, or red/brown triangle indicators.
   - Default to "VEG" if unclear.
4. Set gst_rate to 0 unless a specific item tax percentage is explicitly printed.
5. Set is_raw_dish to true ONLY if the item is sold by weight (e.g. per kg / per 500g / raw fish/meat by weight); otherwise false.
6. Ignore page headers, restaurant phone numbers, addresses, GSTIN, and decorative text.
PROMPT;
    }

    private function extractTextFromDocument(UploadedFile $file, string $ext): string
    {
        $path = $file->getRealPath();

        if ($ext === 'txt') {
            return (string) file_get_contents($path);
        }

        if ($ext === 'docx') {
            $zip = new ZipArchive();
            if ($zip->open($path) !== true) {
                throw new \RuntimeException('Unable to open DOCX document.');
            }
            $xml = $zip->getFromName('word/document.xml');
            $zip->close();

            if ($xml === false) {
                throw new \RuntimeException('Invalid DOCX document structure.');
            }

            // Preserve paragraph & table-row breaks for accurate line-by-line menu parsing
            $xml = str_replace(['</w:p>', '</w:tr>', '</w:tc>'], ["\n", "\n", "\t"], $xml);
            return trim(html_entity_decode(strip_tags($xml), ENT_QUOTES | ENT_XML1, 'UTF-8'));
        }

        if (in_array($ext, ['csv', 'xlsx', 'xls'], true)) {
            $spreadsheet = IOFactory::load($path);
            $lines = [];
            foreach ($spreadsheet->getAllSheets() as $sheet) {
                foreach ($sheet->toArray(null, true, true, false) as $row) {
                    $cells = array_values(array_filter(array_map(fn ($v) => trim((string) $v), $row), fn ($v) => $v !== ''));
                    if (!empty($cells)) {
                        $lines[] = implode(' | ', $cells);
                    }
                }
            }
            return implode("\n", $lines);
        }

        throw new \RuntimeException('Unsupported file format: .' . $ext);
    }

    private function normalizeDishes(array $rawDishes): array
    {
        $clean = [];
        foreach ($rawDishes as $row) {
            if (!is_array($row)) {
                continue;
            }
            $name = trim((string) ($row['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $price = max(0, round((float) ($row['price'] ?? 0), 2));
            $foodTypeRaw = strtoupper(trim((string) ($row['food_type'] ?? 'VEG')));
            $foodType = in_array($foodTypeRaw, ['NON-VEG', 'NON_VEG', 'NON VEG', 'NONVEG', 'EGG'], true)
                ? 'NON-VEG'
                : 'VEG';

            $gstRate = max(0, round((float) ($row['gst_rate'] ?? 0), 2));
            $isRaw = filter_var($row['is_raw_dish'] ?? false, FILTER_VALIDATE_BOOLEAN);

            $clean[] = [
                'name'        => mb_substr($name, 0, 255),
                'price'       => $price,
                'food_type'   => $foodType,
                'gst_rate'    => $gstRate,
                'is_raw_dish' => $isRaw,
            ];
        }

        return $clean;
    }
}
