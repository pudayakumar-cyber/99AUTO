<?php

namespace App\Helpers;

use App\Models\Page;
use App\Support\FaqUrl;

class Helper
{
    /**
     * Page slugs used by menu links during the current request.
     *
     * False marks a missing page; null remains a valid stored slug so the
     * route-generation behavior stays identical to the previous Page model lookup.
     *
     * @var array<int, string|null|false>
     */
    protected static $menuPageSlugs = [];

    /**
     * Load every custom-page menu target in one query.
     */
    public static function primeMenuPageLinks(array $links): void
    {
        $pageIds = self::collectMenuPageIds($links);
        $missingPageIds = array_values(array_diff($pageIds, array_keys(self::$menuPageSlugs)));

        if ($missingPageIds === []) {
            return;
        }

        $pages = Page::query()
            ->whereIn('id', $missingPageIds)
            ->get(['id', 'slug'])
            ->pluck('slug', 'id');

        foreach ($missingPageIds as $pageId) {
            self::$menuPageSlugs[$pageId] = $pages->has($pageId)
                ? $pages->get($pageId)
                : false;
        }
    }

    /**
     * @return array<int, int>
     */
    protected static function collectMenuPageIds(array $links): array
    {
        $pageIds = [];

        foreach ($links as $link) {
            $type = $link['type'] ?? null;

            if (is_numeric($type) && (int) $type > 0) {
                $pageIds[] = (int) $type;
            }

            if (! empty($link['children']) && is_array($link['children'])) {
                $pageIds = array_merge($pageIds, self::collectMenuPageIds($link['children']));
            }
        }

        return array_values(array_unique($pageIds));
    }

 
    public static function renderStarRating($rating, $maxRating = 5)
    {
        $fullStar = "<i class = 'fas fa-star filled'></i>";
        $halfStar = "<i class = 'fas fa-star-half-alt filled'></i>";
        $emptyStar = "<i class = 'fas fa-star'></i>";
        $rating = $rating <= $maxRating ? $rating : $maxRating;

        $fullStarCount = (int) $rating;
        $halfStarCount = ceil($rating) - $fullStarCount;
        $emptyStarCount = $maxRating - $fullStarCount - $halfStarCount;

        $html = str_repeat($fullStar, $fullStarCount);
        $html .= str_repeat($halfStar, $halfStarCount);
        $html .= str_repeat($emptyStar, $emptyStarCount);

        return $html;
    }
    
    public static function getHref($link){
          
     
        $href = "#";

        if ($link["type"] == 'home') {
            $href = route('front.index');
        } 
        else if ($link["type"] == 'shop') {
            $href = route('front.catalog');
        } 
        else if ($link["type"] == 'campaign') {
            $href = route('front.campaign');
        } 
        else if ($link["type"] == 'brand') {
            $href = route('front.brand');
        } 
        else if ($link["type"] == 'blog') {
            $href = route('front.blog');
        }
        else if ($link["type"] == 'faq') {
            $href = FaqUrl::primary();
        } 
        else if ($link["type"] == 'contact') {
            $href = route('front.contact');
        } 
        else {
            $pageid = (int)$link["type"];
            if (array_key_exists($pageid, self::$menuPageSlugs)) {
                $slug = self::$menuPageSlugs[$pageid];
            } else {
                $page = Page::query()->find($pageid, ['id', 'slug']);
                $slug = $page ? $page->slug : false;
                self::$menuPageSlugs[$pageid] = $slug;
            }

            $href = $slug !== false ? route('front.page', [$slug]) : '#';
        }

        return $href;
        
    }

    public static function createMenu($arr){
        echo '<ul style="z-index: 0;" class="submenu">';
        foreach ($arr["children"] as $el) {

            // determine the href
            $href = Helper::getHref($el);

            echo '<li>';
            echo '<a  href="'.$href.'" target="'.$el["target"].'">'.$el["text"].'</a>';
            if (array_key_exists("children", $el)) {
                Helper::createMenu($el);
            }
            echo '</li>';
        }
        echo '</ul>';
    }

    

}


