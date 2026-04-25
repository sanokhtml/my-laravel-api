<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\PromptGenerationResource;
use App\Services\OpenAiService;
use Illuminate\Http\Request;
use App\Http\Requests\GeneratePromptRequest;
use Illuminate\Support\Str;
class PromptGenerationController extends Controller
{
    public function __construct(private OpenAiService $openAiService)
    {

    }

/**
 * List Image Generations
 *
 * Retrieve a paginated list of all image generations created by the
 * authenticated user.
 * Supports filtering by generated prompt and sorting by various fields.
 *
 * @return \Illuminate\Http\Resources\Json\AnonymousResourceCollection
 */
public function index(Request $request)
{
    $user = $request->user();
    $query = $user->promptGenerations();

    // Apply search filter
    if ($request->has('search') && !empty($request->search)) {
        $query->where('general_prompt', 'LIKE', '%' . $request->search . '%');
    }

    // Apply sorting
    $allowedSortFields = ['created_at', 'general_prompt', 'original_file_name', 'file_size'];
    $sortField = 'created_at';
    $sortDirection = 'desc';

    if ($request->has('sort') && !empty($request->sort)) {
        $sort = $request->sort;
        if (str_starts_with($sort, '-')) {
            $sortField = substr($sort, 1);
            $sortDirection = 'desc';
        } else {
            $sortField = $sort;
            $sortDirection = 'asc';
        }
    }

    // Validate sort field
    if (!in_array($sortField, $allowedSortFields)) {
        $sortField = 'created_at';
        $sortDirection = 'desc';
    }

    $query->orderBy($sortField, $sortDirection);

    $perPage = $request->get('per_page', 10);
    $promptGenerations = $query->paginate($perPage);

    return PromptGenerationResource::collection($promptGenerations);
}

    /**
     * Generate Prompt from Image
     *
     * Upload an image and generate a descriptive prompt using AI. The system will:
     * - Store the uploaded image securely
     * - Process it with OpenAI's vision model
     * - Generate a detailed descriptive prompt
     * - Save the generation history for the authenticated user
     * 
     * @param \App\Http\Requests\GeneratePromptRequest $request
     * @return PromptGenerationResource
     */
    public function store(GeneratePromptRequest $request)
    {
        $user = $request->user();
        $image = $request->file('image');

        $originalName = $image->getClientOriginalName();
        $sanitizedName = preg_replace('/[^a-zA-Z0-9._-]/', '_', pathinfo($originalName, PATHINFO_FILENAME));
        $extension = $image->getClientOriginalExtension();
        $safeFileName = $sanitizedName . '_' . Str::random(32) . '.' . $extension;

        $imagePath = $image->storeAs('uploads/images', $safeFileName, 'public');

        $generatedPrompt = $this->openAiService->generatePromptForImage($image);

        $promptGeneration = $user->promptGenerations()->create([
            'image_path' => $imagePath,
            'general_prompt' => $generatedPrompt,
            'original_file_name' => $originalName,
            'file_size' => $image->getSize(),
            'mime_type' => $image->getMimeType(),
        ]);
        
        return new PromptGenerationResource($promptGeneration);
    }
}
