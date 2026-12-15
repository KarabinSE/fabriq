<?php

namespace Karabin\Fabriq\Http\Controllers\Api\Fabriq;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Karabin\Fabriq\Fabriq;

class PageTodoController
{
    public function __invoke(Request $request): JsonResponse
    {
        $seo = Fabriq::getModelClass('page')::query()
            ->whereNotNull('parent_id')
            ->get()
            ->map(function ($page) {
                $content = $page->getSimpleFieldContent();
                $issues = collect([
                    'meta_title' => [50, 60],
                    'meta_description' => [120, 160],
                ])->mapWithKeys(function (array $range, string $field) use ($content) {
                    $value = $content->get($field);
                    $length = mb_strlen((string) $value);
                    $translationKey = $field === 'meta_title' ? 'title' : 'description';

                    if (blank($value)) {
                        $message = __("fabriq::seo.$translationKey");
                    } elseif ($length < $range[0]) {
                        $message = __("fabriq::seo.$translationKey");
                    } elseif ($length > $range[1]) {
                        $message = __("fabriq::seo.$translationKey");
                    } else {
                        return [];
                    }

                    return [$field => $message];
                });

                return $issues->isEmpty() ? null : [
                    'id' => $page->id,
                    'name' => $page->name,
                    'issues' => $issues,
                ];
            })
            ->filter()
            ->values();

        $data = [
            'seo' => $seo,
        ];

        return response()->json($data);
    }
}
