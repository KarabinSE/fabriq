<?php

namespace Karabin\Fabriq\Actions;

use Illuminate\Database\Eloquent\Model;
use Karabin\Fabriq\Fabriq;
use Karabin\Fabriq\Models\Locale as I18nLocale;

class ClonePage
{
    public function __invoke(Model $root, Model $sourcePage, string $pageName = ''): Model
    {
        $page = Fabriq::getModelClass('page');
        $page->name = ($pageName) ? $pageName : 'Kopia av '.$sourcePage->name;
        $page->template_id = $sourcePage->template_id;
        $page->parent_id = $root->id;
        $page->sortindex = ((int) $page::query()
            ->where('parent_id', $root->id)
            ->max('sortindex')) + 10;
        $page->locked = $sourcePage->locked;
        $page->updated_by = auth()->user()->id ?? null;
        $page->save();

        $locales = I18nLocale::where('enabled', 1)
            ->select('iso_code')
            ->orderBy('id', 'desc')->get();

        foreach ($locales as $locale) {
            $content = $sourcePage->getSimpleFieldContent((string) $locale->iso_code);
            $page->updateContent($content->toArray(), $locale->iso_code);
        }

        return $page;
    }
}
