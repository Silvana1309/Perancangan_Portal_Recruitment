<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

abstract class Controller
{
    /**
     * Filter pages answer AJAX requests with only their result fragments, so the browser can swap them in
     * without reloading. A normal request still gets the full page (works without JavaScript).
     *
     * @param  array<int, string>  $fragments
     */
    protected function filterView(Request $request, View $view, array $fragments): View|Response
    {
        if (! $request->ajax()) {
            return $view;
        }

        // no-store: the fragment shares the page URL, so the back button must never show it from cache.
        return response($view->fragments($fragments))
            ->header('Cache-Control', 'no-store, private')
            ->header('Vary', 'X-Requested-With');
    }
}
