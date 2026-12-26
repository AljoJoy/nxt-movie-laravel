import { Form, Head, Link, router } from '@inertiajs/react';
import { useCallback, useEffect, useState } from 'react';
import { store as logout } from '@/actions/App/Http/Controllers/Auth/AuthenticatedSessionController';
import { store as saveReaction } from '@/routes/reactions';
import { feed as recommendationFeed } from '@/routes/recommendations';

type MediaType = 'movie' | 'tv';

type Recommendation = {
    id: number;
    media_type: MediaType;
    title: string;
    overview: string;
    poster_path: string | null;
    release_date: string | null;
    vote_average: number;
    popularity: number;
};

export default function Recommendations() {
    const [items, setItems] = useState<Recommendation[]>([]);
    const [index, setIndex] = useState(0);
    const [loading, setLoading] = useState(true);
    const [submitting, setSubmitting] = useState(false);
    const [error, setError] = useState('');

    const loadFeed = useCallback(async (signal?: AbortSignal) => {
        setLoading(true);
        setError('');

        try {
            const response = await fetch(recommendationFeed.url(), {
                headers: { Accept: 'application/json' },
                signal,
            });
            const payload = (await response.json()) as {
                results?: Recommendation[];
                message?: string;
            };

            if (!response.ok) {
                throw new Error(
                    payload.message ?? 'Recommendations could not be loaded.',
                );
            }

            setItems(payload.results ?? []);
            setIndex(0);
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
                    : 'Recommendations could not be loaded.',
            );
        } finally {
            if (!signal?.aborted) {
                setLoading(false);
            }
        }
    }, []);

    useEffect(() => {
        const controller = new AbortController();
        void loadFeed(controller.signal);

        return () => controller.abort();
    }, [loadFeed]);

    const current = items[index];

    function react(reaction: 'like' | 'dislike') {
        if (!current || submitting) {
            return;
        }

        setError('');
        router.post(
            saveReaction.url(),
            {
                tmdb_id: current.id,
                media_type: current.media_type,
                reaction,
            },
            {
                preserveScroll: true,
                onStart: () => setSubmitting(true),
                onSuccess: () => setIndex((currentIndex) => currentIndex + 1),
                onError: (errors) => {
                    setError(
                        Object.values(errors)[0] ??
                            'Your choice could not be saved.',
                    );
                },
                onFinish: () => setSubmitting(false),
            },
        );
    }

    return (
        <main className="min-h-screen bg-[#101114] text-white">
            <Head title="Your recommendations" />
            <div className="mx-auto max-w-7xl px-5 py-7 sm:px-8">
                <header className="flex items-center justify-between gap-4">
                    <Link href="/" className="text-xl font-bold tracking-tight">
                        <span className="text-rose-400">next</span>frame
                    </Link>
                    <nav className="flex items-center gap-2 sm:gap-4">
                        <Form action={logout.url()} method="post">
                            <button
                                type="submit"
                                className="rounded-full px-3 py-2 text-sm text-white/55 transition hover:text-white"
                            >
                                Log out
                            </button>
                        </Form>
                    </nav>
                </header>

                <section className="mx-auto max-w-4xl py-10 text-center sm:py-14">
                    <p className="text-sm font-semibold tracking-[0.22em] text-rose-300 uppercase">
                        Made for your taste
                    </p>
                    <h1 className="mt-3 text-4xl font-bold tracking-tight sm:text-5xl">
                        Your next watch, one pick at a time.
                    </h1>
                    <p className="mt-4 text-white/55">
                        Like what you’d watch. Pass on what you wouldn’t. We’ll
                        keep learning.
                    </p>
                </section>

                <section className="mx-auto max-w-5xl">
                    {loading ? (
                        <div className="flex min-h-[32rem] items-center justify-center rounded-3xl border border-white/10 bg-white/[0.035]">
                            <p className="text-white/60">
                                Finding a few good picks…
                            </p>
                        </div>
                    ) : error && !current ? (
                        <div className="flex min-h-[28rem] flex-col items-center justify-center rounded-3xl border border-white/10 bg-white/[0.035] p-8 text-center">
                            <p role="alert" className="max-w-lg text-rose-200">
                                {error}
                            </p>
                            <button
                                type="button"
                                onClick={() => void loadFeed()}
                                className="mt-6 rounded-full bg-white px-5 py-2.5 font-semibold text-black transition hover:bg-rose-100"
                            >
                                Try again
                            </button>
                        </div>
                    ) : current ? (
                        <article className="grid overflow-hidden rounded-3xl border border-white/10 bg-white/[0.035] shadow-2xl md:grid-cols-[0.85fr_1.15fr]">
                            <div className="relative min-h-[24rem] bg-gradient-to-br from-slate-800 to-black md:min-h-[36rem]">
                                {current.poster_path && (
                                    <img
                                        src={`https://image.tmdb.org/t/p/w780${current.poster_path}`}
                                        alt={`Poster for ${current.title}`}
                                        className="absolute inset-0 h-full w-full object-cover"
                                    />
                                )}
                                <div className="absolute inset-0 bg-gradient-to-t from-black/80 via-black/10 to-transparent" />
                                <div className="absolute bottom-5 left-5 rounded-full border border-white/20 bg-black/35 px-3 py-1.5 text-xs font-semibold tracking-widest uppercase backdrop-blur">
                                    {current.media_type === 'movie'
                                        ? 'Movie'
                                        : 'Series'}
                                </div>
                            </div>

                            <div className="flex flex-col justify-between p-6 sm:p-9">
                                <div>
                                    <div className="flex flex-wrap items-center gap-2 text-sm text-white/55">
                                        {current.release_date && (
                                            <span>
                                                {current.release_date.slice(
                                                    0,
                                                    4,
                                                )}
                                            </span>
                                        )}
                                        {current.vote_average > 0 && (
                                            <>
                                                <span aria-hidden="true">
                                                    ·
                                                </span>
                                                <span>
                                                    ★{' '}
                                                    {current.vote_average.toFixed(
                                                        1,
                                                    )}{' '}
                                                    on TMDB
                                                </span>
                                            </>
                                        )}
                                    </div>
                                    <h2 className="mt-4 text-3xl leading-tight font-bold sm:text-4xl">
                                        {current.title}
                                    </h2>
                                    <p className="mt-5 leading-7 text-white/65">
                                        {current.overview ||
                                            'No synopsis is available for this title.'}
                                    </p>
                                </div>

                                <div className="mt-10">
                                    <div className="mb-4 h-1.5 overflow-hidden rounded-full bg-white/10">
                                        <div
                                            className="h-full rounded-full bg-rose-400 transition-all"
                                            style={{
                                                width: `${Math.min(((index + 1) / items.length) * 100, 100)}%`,
                                            }}
                                        />
                                    </div>
                                    <p className="mb-5 text-xs tracking-widest text-white/40 uppercase">
                                        Pick {index + 1} of {items.length}
                                    </p>
                                    {error && (
                                        <p
                                            role="alert"
                                            className="mb-3 text-sm text-rose-300"
                                        >
                                            {error}
                                        </p>
                                    )}
                                    <div className="grid grid-cols-2 gap-3">
                                        <button
                                            type="button"
                                            disabled={submitting}
                                            onClick={() => react('dislike')}
                                            className="rounded-xl border border-white/15 px-4 py-3 font-semibold text-white/80 transition hover:border-white/35 hover:bg-white/5 disabled:opacity-50"
                                        >
                                            Pass
                                        </button>
                                        <button
                                            type="button"
                                            disabled={submitting}
                                            onClick={() => react('like')}
                                            className="rounded-xl bg-rose-400 px-4 py-3 font-semibold text-black transition hover:bg-rose-300 disabled:opacity-50"
                                        >
                                            {submitting
                                                ? 'Saving…'
                                                : 'I’m interested'}
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </article>
                    ) : (
                        <div className="flex min-h-[28rem] flex-col items-center justify-center rounded-3xl border border-white/10 bg-white/[0.035] p-8 text-center">
                            <p className="text-sm font-semibold tracking-[0.2em] text-rose-300 uppercase">
                                That’s the list for now
                            </p>
                            <h2 className="mt-3 text-3xl font-bold">
                                You’re all caught up.
                            </h2>
                            <p className="mt-3 max-w-lg leading-7 text-white/55">
                                Your next batch is based on your favorites and
                                the titles you’ve liked. Come back for more
                                picks, or update your starting favorites.
                            </p>
                            <div className="mt-7 flex flex-wrap justify-center gap-3">
                                <button
                                    type="button"
                                    onClick={() => void loadFeed()}
                                    className="rounded-full bg-rose-400 px-5 py-2.5 font-semibold text-black transition hover:bg-rose-300"
                                >
                                    Load more picks
                                </button>
                            </div>
                        </div>
                    )}
                </section>

                <footer className="py-8 text-center text-xs text-white/35">
                    This product uses the TMDB API but is not endorsed or
                    certified by TMDB.
                </footer>
            </div>
        </main>
    );
}
