import { Form, Head, Link, router } from '@inertiajs/react';
import { useEffect, useState, type FormEvent } from 'react';
import { store as saveFavorites } from '@/routes/onboarding';
import { search as searchTitles } from '@/routes/tmdb';
import { store as logout } from '@/actions/App/Http/Controllers/Auth/AuthenticatedSessionController';

type MediaType = 'movie' | 'tv';

type SearchTitle = {
    id: number;
    title: string;
    overview: string;
    poster_path: string | null;
    release_date: string | null;
    vote_average: number;
};

type Favorite = {
    tmdb_id: number;
    media_type: MediaType;
};

type PickerProps = {
    mediaType: MediaType;
    selected: SearchTitle[];
    onToggle: (title: SearchTitle) => void;
};

function MediaPicker({ mediaType, selected, onToggle }: PickerProps) {
    const [query, setQuery] = useState('');
    const [results, setResults] = useState<SearchTitle[]>([]);
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState('');
    const singular = mediaType === 'movie' ? 'movie' : 'series';

    useEffect(() => {
        const normalizedQuery = query.trim();

        if (normalizedQuery.length < 2) {
            setResults([]);
            setError('');
            setLoading(false);
            return;
        }

        const controller = new AbortController();
        const timeout = window.setTimeout(async () => {
            setLoading(true);
            setError('');

            try {
                const response = await fetch(
                    searchTitles.url({
                        query: {
                            media_type: mediaType,
                            query: normalizedQuery,
                        },
                    }),
                    {
                        headers: { Accept: 'application/json' },
                        signal: controller.signal,
                    },
                );
                const payload = (await response.json()) as {
                    results?: SearchTitle[];
                    message?: string;
                };

                if (!response.ok) {
                    throw new Error(
                        payload.message ?? 'Search could not be completed.',
                    );
                }

                setResults(payload.results ?? []);
            } catch (caught) {
                if (
                    caught instanceof DOMException &&
                    caught.name === 'AbortError'
                ) {
                    return;
                }

                setError(
                    caught instanceof Error
                        ? caught.message
                        : 'Search could not be completed.',
                );
            } finally {
                if (!controller.signal.aborted) {
                    setLoading(false);
                }
            }
        }, 300);

        return () => {
            window.clearTimeout(timeout);
            controller.abort();
        };
    }, [mediaType, query]);

    return (
        <section className="rounded-3xl border border-white/10 bg-white/[0.035] p-5 sm:p-6">
            <div className="flex items-start justify-between gap-4">
                <div>
                    <p className="text-sm font-semibold tracking-[0.16em] text-white/45 uppercase">
                        {mediaType === 'movie' ? '01 · Movies' : '02 · Series'}
                    </p>
                    <h2 className="mt-2 text-2xl font-bold">
                        Your favorite{' '}
                        {mediaType === 'movie' ? 'movies' : 'series'}
                    </h2>
                </div>
                <span className="rounded-full bg-rose-400/15 px-3 py-1.5 text-sm font-semibold text-rose-200">
                    {selected.length} / 5
                </span>
            </div>

            <label className="mt-5 block">
                <span className="sr-only">
                    Search {mediaType === 'movie' ? 'movies' : 'series'}
                </span>
                <input
                    value={query}
                    onChange={(event) => setQuery(event.target.value)}
                    type="search"
                    placeholder={`Search for a ${singular}…`}
                    className="w-full rounded-xl border border-white/10 bg-black/30 px-4 py-3 text-white transition outline-none placeholder:text-white/35 focus:border-rose-300"
                />
            </label>

            <div
                className="mt-4 flex min-h-8 items-center text-sm text-white/55"
                aria-live="polite"
            >
                {loading && <span>Searching TMDB…</span>}
                {!loading && error && (
                    <span className="text-rose-300">{error}</span>
                )}
                {!loading &&
                    !error &&
                    query.trim().length > 0 &&
                    query.trim().length < 2 && (
                        <span>Enter at least 2 characters to search.</span>
                    )}
                {!loading &&
                    !error &&
                    query.trim().length >= 2 &&
                    results.length === 0 && (
                        <span>No matches yet. Try another title.</span>
                    )}
            </div>

            <div className="mt-2 grid max-h-[30rem] gap-3 overflow-y-auto pr-1">
                {results.map((title) => {
                    const isSelected = selected.some(
                        (item) => item.id === title.id,
                    );
                    const isAtLimit = selected.length === 5 && !isSelected;

                    return (
                        <button
                            key={title.id}
                            type="button"
                            disabled={isAtLimit}
                            onClick={() => onToggle(title)}
                            aria-pressed={isSelected}
                            className={`flex w-full items-center gap-3 rounded-2xl border p-3 text-left transition ${
                                isSelected
                                    ? 'border-rose-300/70 bg-rose-400/10'
                                    : 'border-white/10 bg-black/20 hover:border-white/25'
                            } disabled:cursor-not-allowed disabled:opacity-40`}
                        >
                            {title.poster_path ? (
                                <img
                                    src={`https://image.tmdb.org/t/p/w92${title.poster_path}`}
                                    alt=""
                                    className="h-20 w-14 shrink-0 rounded-lg object-cover"
                                    loading="lazy"
                                />
                            ) : (
                                <div className="flex h-20 w-14 shrink-0 items-center justify-center rounded-lg bg-white/10 text-[10px] text-white/40">
                                    NO POSTER
                                </div>
                            )}
                            <span className="min-w-0 flex-1">
                                <span className="block truncate font-semibold">
                                    {title.title}
                                </span>
                                <span className="mt-1 block text-sm text-white/50">
                                    {title.release_date?.slice(0, 4) ||
                                        'Release date unknown'}
                                    {title.vote_average > 0 &&
                                        ` · ★ ${title.vote_average.toFixed(1)}`}
                                </span>
                                <span className="mt-1 line-clamp-2 block text-xs leading-5 text-white/45">
                                    {title.overview || 'No synopsis available.'}
                                </span>
                            </span>
                            <span className="shrink-0 text-sm font-semibold text-rose-200">
                                {isSelected ? 'Selected' : 'Add'}
                            </span>
                        </button>
                    );
                })}
            </div>

            {selected.length > 0 && (
                <div className="mt-5 border-t border-white/10 pt-4">
                    <p className="mb-3 text-xs font-semibold tracking-widest text-white/45 uppercase">
                        Your picks
                    </p>
                    <div className="flex flex-wrap gap-2">
                        {selected.map((title) => (
                            <button
                                key={title.id}
                                type="button"
                                onClick={() => onToggle(title)}
                                className="max-w-full truncate rounded-full border border-rose-300/30 bg-rose-400/10 px-3 py-1.5 text-sm text-rose-100 transition hover:bg-rose-400/20"
                                aria-label={`Remove ${title.title}`}
                            >
                                {title.title} <span aria-hidden="true">×</span>
                            </button>
                        ))}
                    </div>
                </div>
            )}
        </section>
    );
}

export default function Onboarding({ favorites }: { favorites: Favorite[] }) {
    const [movies, setMovies] = useState<SearchTitle[]>(
        favorites
            .filter((favorite) => favorite.media_type === 'movie')
            .map((favorite) => ({
                id: favorite.tmdb_id,
                title: `Movie #${favorite.tmdb_id}`,
                overview: '',
                poster_path: null,
                release_date: null,
                vote_average: 0,
            })),
    );
    const [series, setSeries] = useState<SearchTitle[]>(
        favorites
            .filter((favorite) => favorite.media_type === 'tv')
            .map((favorite) => ({
                id: favorite.tmdb_id,
                title: `Series #${favorite.tmdb_id}`,
                overview: '',
                poster_path: null,
                release_date: null,
                vote_average: 0,
            })),
    );
    const [saving, setSaving] = useState(false);
    const [saveError, setSaveError] = useState('');
    const isReady = movies.length === 5 && series.length === 5;

    function toggleFavorite(mediaType: MediaType, title: SearchTitle) {
        const setSelected = mediaType === 'movie' ? setMovies : setSeries;

        setSelected((current) => {
            if (current.some((item) => item.id === title.id)) {
                return current.filter((item) => item.id !== title.id);
            }

            if (current.length >= 5) {
                return current;
            }

            return [...current, title];
        });
    }

    function submitFavorites(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        setSaveError('');

        if (!isReady) {
            setSaveError(
                'Choose exactly five movies and five series to continue.',
            );
            return;
        }

        router.put(
            saveFavorites.url(),
            {
                movies: movies.map((title) => title.id),
                series: series.map((title) => title.id),
            },
            {
                preserveScroll: true,
                onStart: () => setSaving(true),
                onError: (errors) => {
                    setSaveError(
                        Object.values(errors)[0] ??
                            'Your favorites could not be saved.',
                    );
                },
                onFinish: () => setSaving(false),
            },
        );
    }

    return (
        <main className="min-h-screen bg-[#101114] text-white">
            <Head title="Choose your favorites" />
            <div className="mx-auto max-w-7xl px-5 py-7 sm:px-8">
                <header className="flex items-center justify-between gap-4">
                    <Link href="/" className="text-xl font-bold tracking-tight">
                        <span className="text-rose-400">next</span>frame
                    </Link>
                    <Form action={logout.url()} method="post">
                        <button
                            type="submit"
                            className="rounded-full border border-white/15 px-4 py-2 text-sm text-white/70 transition hover:border-white/35 hover:text-white"
                        >
                            Log out
                        </button>
                    </Form>
                </header>

                <section className="mx-auto max-w-3xl py-12 text-center sm:py-16">
                    <p className="text-sm font-semibold tracking-[0.22em] text-rose-300 uppercase">
                        First, let’s get your taste
                    </p>
                    <h1 className="mt-4 text-4xl font-bold tracking-tight sm:text-5xl">
                        What do you already love?
                    </h1>
                    <p className="mx-auto mt-5 max-w-2xl leading-7 text-white/60">
                        Pick five movies and five series. We’ll use these as
                        your starting point, then learn from every like and
                        pass.
                    </p>
                </section>

                <form onSubmit={submitFavorites}>
                    <div className="grid items-start gap-5 lg:grid-cols-2">
                        <MediaPicker
                            mediaType="movie"
                            selected={movies}
                            onToggle={(title) => toggleFavorite('movie', title)}
                        />
                        <MediaPicker
                            mediaType="tv"
                            selected={series}
                            onToggle={(title) => toggleFavorite('tv', title)}
                        />
                    </div>

                    <div className="sticky bottom-0 z-10 mt-6 rounded-2xl border border-white/10 bg-[#17181c]/95 p-4 shadow-xl backdrop-blur sm:flex sm:items-center sm:justify-between sm:px-6">
                        <div className="text-sm text-white/65">
                            <span className="font-semibold text-white">
                                {movies.length}/5 movies
                            </span>
                            <span className="mx-2 text-white/25">·</span>
                            <span className="font-semibold text-white">
                                {series.length}/5 series
                            </span>
                            <p className="mt-1 text-xs text-white/40">
                                You need all ten picks to start.
                            </p>
                        </div>
                        <div className="mt-3 flex items-center gap-4 sm:mt-0">
                            {saveError && (
                                <p
                                    role="alert"
                                    className="text-sm text-rose-300"
                                >
                                    {saveError}
                                </p>
                            )}
                            <button
                                type="submit"
                                disabled={!isReady || saving}
                                className="w-full rounded-full bg-rose-400 px-6 py-3 font-semibold text-black transition hover:bg-rose-300 disabled:cursor-not-allowed disabled:opacity-40 sm:w-auto"
                            >
                                {saving ? 'Saving…' : 'Find my picks'}
                            </button>
                        </div>
                    </div>
                </form>

                <footer className="py-7 text-center text-xs text-white/35">
                    This product uses the TMDB API but is not endorsed or
                    certified by TMDB.
                </footer>
            </div>
        </main>
    );
}
