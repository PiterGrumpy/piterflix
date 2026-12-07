@extends('layouts.layout')

@php
    $secciones = [
        'pelicula' => [
            'titulo' => 'Películas',
            'descripcion' => 'Todo nuestro catálogo de películas, listo para disfrutar cuando quieras.',
        ],
        'serie' => [
            'titulo' => 'Series',
            'descripcion' => 'Historias que enganchan temporada tras temporada.',
        ],
        'recomendados' => [
            'titulo' => 'Recomendados para ti',
            'descripcion' => 'Una selección personalizada a partir de lo que ves, descargas y guardas.',
        ],
        'novedades' => [
            'titulo' => 'Novedades',
            'descripcion' => 'Los últimos títulos incorporados al catálogo de Piterflix.',
        ],
        'proximamente' => [
            'titulo' => 'Próximamente',
            'descripcion' => 'Estrenos recientes y títulos que están a punto de llegar.',
        ],
    ];

    $seccion = $secciones[$section];
    $esPaginado = $medias instanceof \Illuminate\Pagination\LengthAwarePaginator;
    $total = $esPaginado ? $medias->total() : $medias->count();
@endphp

@section('content')
    <section class="section-page">
        <div class="container">
            <header class="section-hero">
                <span class="section-eyebrow">Catálogo Piterflix</span>
                <h1 class="section-title">{{ $seccion['titulo'] }}</h1>
                <p class="section-description">{{ $seccion['descripcion'] }}</p>
                <span class="section-count">
                    {{ $total }} {{ $total === 1 ? 'título' : 'títulos' }}
                </span>
            </header>

            @if($medias->isEmpty())
                <div class="section-empty">
                    <i class="fa fa-film" aria-hidden="true"></i>
                    <h2>Todavía no hay títulos en esta sección</h2>
                    <p>Vuelve a pasarte pronto: el catálogo se actualiza con frecuencia.</p>
                </div>
            @else
                <div class="row g-4 media-grid">
                    @foreach($medias as $media)
                        @php
                            $poster = $media->poster ?: $media->imagen;
                            $generos = $media->generos->take(2)->pluck('nombre')->join(' · ');
                        @endphp
                        <div class="col-6 col-sm-4 col-md-3 col-xl-2">
                            <article class="media-card">
                                <a class="media-card-link" href="{{ route('reproduccion', ['media' => $media->id]) }}" aria-label="Reproducir {{ $media->titulo }}">
                                    <div class="media-poster">
                                        @if($poster)
                                            <img loading="lazy" decoding="async" src="{{ $poster }}" alt="Póster de {{ $media->titulo }}">
                                        @else
                                            <span class="media-poster-placeholder"><i class="fa fa-film" aria-hidden="true"></i></span>
                                        @endif
                                        <span class="media-type">{{ $media->tipo === 'pelicula' ? 'Película' : 'Serie' }}</span>
                                        @if($media->anoEstreno)
                                            <span class="media-year">{{ $media->anoEstreno }}</span>
                                        @endif
                                        <span class="media-play"><i class="fa fa-play" aria-hidden="true"></i></span>
                                    </div>
                                    <div class="media-info">
                                        <h2 class="media-title">{{ $media->titulo }}</h2>
                                        <div class="media-meta">
                                            @if($media->tipo === 'pelicula' && $media->duracion)
                                                <span>{{ $media->duracion }} min</span>
                                            @else
                                                <span>{{ $media->tipo === 'pelicula' ? 'Película' : 'Serie' }}</span>
                                            @endif
                                            @if($generos)
                                                <span>{{ $generos }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </a>
                            </article>
                        </div>
                    @endforeach
                </div>

                @if($esPaginado && $medias->hasPages())
                    <div class="section-pagination">
                        {{ $medias->links('pagination::bootstrap-5') }}
                    </div>
                @endif
            @endif
        </div>
    </section>
@endsection
