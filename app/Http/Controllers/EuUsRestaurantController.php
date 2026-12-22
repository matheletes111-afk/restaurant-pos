<?php

namespace App\Http\Controllers;

class EuUsRestaurantController extends RestaurantController
{
    protected bool $isEuUs = true;
    protected string $routePrefix = 'eu_us.manage.restaurant';
    protected string $pageTitle = 'EU / US Restaurant Master';
}
