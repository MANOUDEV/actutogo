<?php

namespace App\Http\Controllers\Api\Web\Frontoffice;

use App\Http\Controllers\Api\BaseController;
use App\Models\Category;
use App\Models\Newsletter;
use App\Models\Publication;
use App\Models\Tag;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use App\Services\Security\FormSecurityService;

class IncludesController extends BaseController
{
    public function togoactualiteRequestData()
    {
        $togoactualiteData = Publication::query()
            ->where('status', 'publish')
            ->where('publication_type_id', 1)
            ->whereHas('categories', function ($query) {
                $query->whereIn('categories.id', [35, 1, 2, 27, 34]);
            })
            ->with([
                'author',
                'coverMedia',
            ])
            ->latest('published_at')
            ->take(4)
            ->get();

        if ($togoactualiteData->isEmpty()) {
            return $this->sendError(
                'Aucune publication de togoactualite trouvée.',
                [],
                404
            );
        }

        return $this->sendResponse(
            $togoactualiteData,
            'Publications de togoactualite récupérées.'
        );
    }

    private function getCategoryPublications(int $categoryId)
    {
        return Publication::query()
            ->where('status', 'publish')
            ->where('publication_type_id', 1)
            ->whereHas('categories', function ($query) use ($categoryId) {
                $query->where('categories.id', $categoryId);
            })
            ->with([
                'author',
                'coverMedia',
            ])
            ->latest('published_at')
            ->take(4)
            ->get();
    }

    public function rubriquesRequestData()
    {
        $rubriquesData = $this->getCategoryPublications(28);

        if ($rubriquesData->isEmpty()) {
            return $this->sendError(
                'Aucune publication de rubriques trouvée.',
                [],
                404
            );
        }

        return $this->sendResponse(
            $rubriquesData,
            'Publications de rubriques récupérées.'
        );
    }

    public function diplomatieRequestData()
    {
        $diplomatieData = $this->getCategoryPublications(11);

        if ($diplomatieData->isEmpty()) {
            return $this->sendError(
                'Aucune publication de diplomatie trouvée.',
                [],
                404
            );
        }

        return $this->sendResponse(
            $diplomatieData,
            'Publications de diplomatie récupérées.'
        );
    }

    public function chroniquesRequestData()
    {
        $chroniquesData = $this->getCategoryPublications(5);

        if ($chroniquesData->isEmpty()) {
            return $this->sendError(
                'Aucune publication de chroniques trouvée.',
                [],
                404
            );
        }

        return $this->sendResponse(
            $chroniquesData,
            'Publications de chroniques récupérées.'
        );
    }

    public function economieRequestData()
    {
        $economieData = $this->getCategoryPublications(12);

        if ($economieData->isEmpty()) {
            return $this->sendError(
                'Aucune publication de economie trouvée.',
                [],
                404
            );
        }

        return $this->sendResponse(
            $economieData,
            'Publications de economie récupérées.'
        );
    }

    public function diasporaRequestData()
    {
        $diasporaData = $this->getCategoryPublications(10);

        if ($diasporaData->isEmpty()) {
            return $this->sendError(
                'Aucune publication de diaspora trouvée.',
                [],
                404
            );
        }

        return $this->sendResponse(
            $diasporaData,
            'Publications de diaspora récupérées.'
        );
    }

    public function fenetreSurLAfriqueRequestData()
    {
        $fenetreSurLAfriqueRequestData = $this->getCategoryPublications(16);

        if ($fenetreSurLAfriqueRequestData->isEmpty()) {
            return $this->sendError(
                'Aucune publication de fenetreSurLAfriqueRequest trouvée.',
                [],
                404
            );
        }

        return $this->sendResponse(
            $fenetreSurLAfriqueRequestData,
            'Publications de fenetreSurLAfriqueRequest récupérées.'
        );
    }

    public function internationalRequestData()
    {
        $internationalData = $this->getCategoryPublications(20);

        if ($internationalData->isEmpty()) {
            return $this->sendError(
                'Aucune publication de international trouvée.',
                [],
                404
            );
        }

        return $this->sendResponse(
            $internationalData,
            'Publications de international récupérées.'
        );
    }

    public function mondeRequestData()
    {
        $mondeData = $this->getCategoryPublications(24);

        if ($mondeData->isEmpty()) {
            return $this->sendError(
                'Aucune publication de monde trouvée.',
                [],
                404
            );
        }

        return $this->sendResponse(
            $mondeData,
            'Publications de monde récupérées.'
        );
    }

    public function afriqueRequestData()
    {
        $afriqueData = $this->getCategoryPublications(3);

        if ($afriqueData->isEmpty()) {
            return $this->sendError(
                'Aucune publication de afrique trouvée.',
                [],
                404
            );
        }

        return $this->sendResponse(
            $afriqueData,
            'Publications de afrique récupérées.'
        );
    }

    public function sportsRequestData()
    {
        $sportsData = $this->getCategoryPublications(31);

        if ($sportsData->isEmpty()) {
            return $this->sendError(
                'Aucune publication de sports trouvée.',
                [],
                404
            );
        }

        return $this->sendResponse(
            $sportsData,
            'Publications de sports récupérées.'
        );
    }

    public function canRequestData()
    {
        $canData = $this->getCategoryPublications(4);

        if ($canData->isEmpty()) {
            return $this->sendError(
                'Aucune publication de can trouvée.',
                [],
                404
            );
        }

        return $this->sendResponse(
            $canData,
            'Publications de can récupérées.'
        );
    }

    public function togoRequestData()
    {
        $togoData = $this->getCategoryPublications(34);

        if ($togoData->isEmpty()) {
            return $this->sendError(
                'Aucune publication de togo trouvée.',
                [],
                404
            );
        }

        return $this->sendResponse(
            $togoData,
            'Publications de togo récupérées.'
        );
    }


    public function newsletterStoreRequest(
        Request $request,
        FormSecurityService $formSecurity
    ) {
        $form = config('form-security.forms.newsletter');

        if (
            !is_array($form)
            || !($form['enabled'] ?? false)
            || !is_string($form['level'] ?? null)
        ) {
            return $this->sendError(
                'Ce formulaire est temporairement indisponible.',
                [],
                503
            );
        }

        $security = $formSecurity->validate(
            $request,
            'newsletter',
            $form['level']
        );

        if (!($security['success'] ?? false)) {
            return $this->sendError(
                $security['message'] ?? 'La vérification de sécurité a échoué.',
                [
                    'event' => $security['event'] ?? null,
                    'captcha' => $security['captcha'] ?? null,
                    'details' => $security['details'] ?? [],
                    'retry_after' => $security['retry_after'] ?? null,
                ],
                $security['status'] ?? 422
            );
        }

        $validator = Validator::make(
            $request->all(),
            [
                'email' => [
                    'required',
                    'email',
                    'max:255',
                    'unique:newsletters,email',
                ],
            ],
            [
                'email.required' => 'Votre email est obligatoire.',
                'email.email' => 'Veuillez entrer un email valide.',
                'email.unique' => 'Cet email est déjà enregistré.',
            ]
        );

        if ($validator->fails()) {
            return $this->sendError(
                'Erreur de validation',
                $validator->errors(),
                422
            );
        }

        $newsletter = Newsletter::create([
            'email' => $request->email,
            'slug' => Str::slug($request->email),
        ]);

        if (!$newsletter) {
            return $this->sendError(
                'Impossible d’enregistrer cet email.',
                [],
                500
            );
        }

        return $this->sendResponse(
            $newsletter,
            'Email enregistré.'
        );
    }

    public function tagsRequestData()
    {
        $tags = Tag::query()
            ->withCount('publications')
            ->orderByDesc('publications_count')
            ->take(10)
            ->get([
                'id',
                'name',
                'slug',
            ]);

        if ($tags->isEmpty()) {
            return $this->sendError(
                'Aucun mot clé disponible.',
                [],
                404
            );
        }

        return $this->sendResponse(
            $tags,
            'Liste des mots clés populaires'
        );
    }

    public function categoryRequestData()
    {
        $categories = Category::query()
            ->withCount('publications')
            ->orderByDesc('publications_count')
            ->take(8)
            ->get([
                'id',
                'name',
                'slug',
                'publications_count',
            ]);

        if ($categories->isEmpty()) {
            return $this->sendError(
                'Aucune catégorie disponible.',
                [],
                404
            );
        }

        return $this->sendResponse(
            $categories,
            'Liste des catégories populaires'
        );
    }

    public function publicationsRequestData()
    {
        $publications = Publication::query()
            ->where('status', 'publish')
            ->where('publication_type_id', 1)
            ->whereDate('published_at', '>', '2026-04-30')
            ->with([
                'author',
                'categories',
                'coverMedia',
            ])
            ->latest('published_at')
            ->take(3)
            ->get();

        if ($publications->isEmpty()) {
            return $this->sendError(
                'Aucune publication populaire trouvée.',
                [],
                404
            );
        }

        return $this->sendResponse(
            $publications,
            'Liste des publications populaires'
        );
    }
}
