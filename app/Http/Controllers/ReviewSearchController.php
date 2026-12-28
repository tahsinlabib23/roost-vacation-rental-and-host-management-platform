<?php

namespace App\Http\Controllers;

use App\Http\Requests\SearchReviewsRequest;
use App\Services\ReviewSearch;
use Illuminate\View\View;

class ReviewSearchController extends Controller
{
    public function __invoke(SearchReviewsRequest $request, ReviewSearch $service): View
    {
        $search = $request->validated('q') ?? '';
        $type = $request->validated('type') ?? 'all';

        return view('reviews.search', ['search' => $search, 'type' => $type, 'results' => $service->search($search, $type)]);
    }
}
