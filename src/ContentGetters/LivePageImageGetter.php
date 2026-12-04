<?php

namespace Karabin\Fabriq\ContentGetters;

use Karabin\Fabriq\Data\ContentResourceIdsData;
use Karabin\Fabriq\Data\ContentValueMetaData;
use Karabin\Fabriq\Data\LivePageImageData;
use Karabin\Fabriq\Models\ContentValue;
use Karabin\Fabriq\Models\Image;

class LivePageImageGetter extends BaseGetter implements GetterInterface
{
    public static function get(ContentValue $contentValue, bool $publishing = false): mixed
    {
        if (empty($contentValue->toArray())) {
            return new ContentValueMetaData($contentValue->id);
        }

        if ($contentValue->value === null || empty($contentValue->value)) {
            return null;
        }

        $ids = ContentResourceContext::extractIds($contentValue->value);
        if ($ids === []) {
            return null;
        }

        $images = [];
        foreach (ContentResourceContext::findMany('image', $ids) as $resource) {
            if ($resource instanceof Image) {
                $images[] = $resource;
            }
        }

        if ($images === []) {
            return null;
        }

        if ($publishing) {
            return new ContentResourceIdsData(array_map(fn (Image $image) => (int) $image->id, $images));
        }

        $formatted = [];
        foreach ($images as $image) {
            $media = $image->getFirstMedia('images');
            if (! $media) {
                $formatted[] = null;

                continue;
            }

            $responsiveImage = $media->responsiveImages()->files->first();
            $formatted[] = new LivePageImageData(
                id: (int) $image->id,
                file_name: (string) $media->file_name,
                src: (string) $media->getUrl(),
                alt_text: (string) $image->alt_text,
                caption: $image->caption,
                mime_type: (string) $media->mime_type,
                size: (int) $media->size,
                width: $responsiveImage?->width(),
                height: $responsiveImage?->height(),
                custom_crop: (bool) $image->custom_crop,
                x_position: (string) $image->x_position,
                y_position: (string) $image->y_position,
                meta_id: $contentValue->id,
                tiny_svg: (string) $media->getCustomProperty('tiny_svg', ''),
            );
        }

        if (ContentResourceContext::hasMultipleReferenceValues($contentValue->value, $ids)) {
            return collect($formatted);
        }

        return $formatted[0] ?? null;
    }
}
