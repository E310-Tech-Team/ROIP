<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\InitiativeResource;
use App\Models\Initiative;
use Illuminate\Http\Request;

class InitiativeController extends Controller
{
    public function index()
    {
        // Publicly available active initiatives
        return InitiativeResource::collection(Initiative::where('status', 'active')->get());
    }

    public function show(Initiative $initiative)
    {
        return new InitiativeResource($initiative);
    }
}
