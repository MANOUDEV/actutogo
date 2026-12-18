<?php
use App\Models\Publication;
  function tendances()
    {
        if(!Publication::where('status', 'publish')->exists()){

            $articles_count = 0 ;

            return $articles_count;

        }else{

            $tendances = Publication::where('status', 'publish')
            ->where('publication_type_id', 1)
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
            ->take(5)
            ->get();

            return  $tendances;

        }
    }

    
