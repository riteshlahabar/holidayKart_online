<?php

namespace App\Http\Controllers;

use App\Http\Requests\CustomPackageDraftRequest;
use App\Services\CustomPackageDraftService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomPackageDraftController extends Controller
{
    public function __construct(
        protected CustomPackageDraftService $drafts
    ) {}

    public function store(CustomPackageDraftRequest $request): JsonResponse
    {
        $this->drafts->store($request->user('customer'), $request->validated('builder_state'));

        return response()->json(['success' => true]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $this->drafts->forget($request->user('customer'));

        return response()->json(['success' => true]);
    }
}
