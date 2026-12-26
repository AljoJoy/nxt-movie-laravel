import { Head } from '@inertiajs/react';
import { Link } from '@inertiajs/react';
import { login } from '@/routes';
import { create as register } from '@/actions/App/Http/Controllers/Auth/RegisteredUserController';

export default function Welcome() {
    return (
        <main className="min-h-screen bg-[#101114] text-white">
            <Head title="Find your next watch" />
            <div className="mx-auto flex min-h-screen max-w-7xl flex-col px-6">
                <header className="flex items-center justify-between py-7">
                    <Link href="/" className="text-xl font-bold tracking-tight">
                        <span className="text-rose-400">next</span>frame
                    </Link>
                    <nav className="flex items-center gap-3">
                        <Link
                            href={login.url()}
                            className="rounded-full px-4 py-2 text-sm text-white/75 transition hover:text-white"
                        >
                            Log in
                        </Link>
                        <Link
                            href={register.url()}
                            className="rounded-full bg-white px-5 py-2.5 text-sm font-semibold text-black transition hover:bg-rose-100"
                        >
                            Get started
                        </Link>
                    </nav>
                </header>

                <section className="grid flex-1 items-center gap-12 py-16 lg:grid-cols-[1.05fr_0.95fr]">
                    <div className="max-w-2xl">
                        <p className="mb-5 text-sm font-semibold tracking-[0.24em] text-rose-300 uppercase">
                            Your next favorite is out there
                        </p>
                        <h1 className="text-5xl leading-[1.05] font-bold tracking-tight sm:text-6xl">
                            Less scrolling.
                            <br />
                            <span className="text-white/45">
                                More “let’s watch this.”
                            </span>
                        </h1>
                        <p className="mt-7 max-w-xl text-lg leading-8 text-white/65">
                            Tell us five movies and five series you love. We’ll
                            turn your taste into a stream of picks you can keep,
                            skip, and make your own.
                        </p>
                        <Link
                            href={register.url()}
                            className="mt-9 inline-flex items-center gap-3 rounded-full bg-rose-400 px-6 py-3.5 font-semibold text-black transition hover:bg-rose-300"
                        >
                            Build my watchlist
                            <span aria-hidden="true">→</span>
                        </Link>
                    </div>

                    <div className="relative mx-auto grid w-full max-w-lg grid-cols-2 gap-4">
                        <div className="absolute inset-12 rounded-full bg-rose-500/20 blur-3xl" />
                        <article className="relative mt-12 flex aspect-[0.72] flex-col justify-end overflow-hidden rounded-3xl border border-white/10 bg-gradient-to-br from-indigo-950 via-slate-800 to-black p-6 shadow-2xl">
                            <span className="text-xs font-semibold tracking-widest text-rose-200 uppercase">
                                Movie night
                            </span>
                            <h2 className="mt-2 text-2xl font-bold">
                                A story worth staying in for.
                            </h2>
                        </article>
                        <article className="relative flex aspect-[0.72] flex-col justify-end overflow-hidden rounded-3xl border border-white/10 bg-gradient-to-br from-amber-900 via-stone-800 to-black p-6 shadow-2xl">
                            <span className="text-xs font-semibold tracking-widest text-amber-200 uppercase">
                                Your kind of series
                            </span>
                            <h2 className="mt-2 text-2xl font-bold">
                                One more episode? Absolutely.
                            </h2>
                        </article>
                    </div>
                </section>

                <footer className="border-t border-white/10 py-5 text-xs leading-5 text-white/40">
                    This product uses the TMDB API but is not endorsed or
                    certified by TMDB.
                </footer>
            </div>
        </main>
    );
}
