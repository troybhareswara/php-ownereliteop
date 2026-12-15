<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UploadThumbnailRequest;
use App\Services\PropertyService;
use Illuminate\Http\JsonResponse;

class UploadApiController extends Controller
{
    public function __construct(private readonly PropertyService $propertyService)
    {
    }

    public function store(UploadThumbnailRequest $request): JsonResponse
    {
        $path = $this->propertyService->storeThumbnail($request->file('file'));

        return response()->json([
            'data' => ['path' => $path],
            'message' => 'File uploaded',
        ]);
    }
}
