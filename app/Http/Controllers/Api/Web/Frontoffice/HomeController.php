<?php
namespace App\Http\Controllers\Api\Web\Frontoffice;

use App\Http\Controllers\Api\BaseController;
use App\Models\Publication;

class HomeController extends BaseController
{
    public function home()
    {
        if (!Publication::where('status', 'publish')->exists()) {
            return view('errors.HomePageControlEmpty');
        }

        $alaUne = Publication::where('status', 'publish')
            ->with([
                'author',
                'user',
                'publicationType',
                'categories',
                'tags',
                'coverMedia',
                'mediaFiles',
            ])
            ->latest('published_at')
            ->take(17)
            ->get();

        $heroPublications = $alaUne->take(6);
        $sidePublications = $alaUne->slice(6, 4);
        $latestPublications = $alaUne->slice(10, 6);

        return view('welcome', compact(
            'alaUne',
            'heroPublications',
            'sidePublications',
            'latestPublications'
        ));
    }
}
