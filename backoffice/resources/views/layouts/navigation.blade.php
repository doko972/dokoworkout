{{-- Menu latéral du back-office. Alpine.js gère l'ouverture du menu sur mobile (open). --}}
<nav class="sidebar" x-data="{ open: false }" aria-label="Navigation principale">
    <div class="sidebar__bar">
        <a class="sidebar__logo" href="{{ route('dashboard') }}">
            <img class="sidebar__logo-img" src="{{ asset('favicon.svg') }}" alt="">
            {{ config('app.name') }}
        </a>

        <button class="sidebar__toggle" type="button" @click="open = ! open"
                :aria-expanded="open.toString()" aria-controls="sidebar-menu" aria-label="Ouvrir ou fermer le menu">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path x-show="! open" d="M4 6h16M4 12h16M4 18h16" />
                <path x-show="open" d="M6 6l12 12M18 6L6 18" />
            </svg>
        </button>
    </div>

    <div class="sidebar__menu" id="sidebar-menu" :class="{ 'is-open': open }">
        <ul class="sidebar__list">
            <li>
                <a class="sidebar__link {{ request()->routeIs('dashboard') ? 'is-active' : '' }}" href="{{ route('dashboard') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 3h8v8H3zM13 3h8v5h-8zM13 10h8v11h-8zM3 13h8v8H3z"/></svg>
                    Tableau de bord
                </a>
            </li>
            <li>
                <a class="sidebar__link {{ request()->routeIs('programs.*') ? 'is-active' : '' }}" href="{{ route('programs.index') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="4" y="4" width="16" height="17" rx="2"/><path d="M8 2v4M16 2v4M8 11h8M8 15h5"/></svg>
                    Mes programmes
                </a>
            </li>
            <li>
                <a class="sidebar__link {{ request()->routeIs('history.*') ? 'is-active' : '' }}" href="{{ route('history.index') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                    Historique
                </a>
            </li>
            <li>
                <a class="sidebar__link {{ request()->routeIs('recipes.*') ? 'is-active' : '' }}" href="{{ route('recipes.index') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 11h16a8 8 0 0 1-16 0zM8 21h8M9 7V4M13 7V3"/></svg>
                    Mes recettes
                </a>
            </li>
            <li>
                <a class="sidebar__link {{ request()->routeIs('meal-plans.*') ? 'is-active' : '' }}" href="{{ route('meal-plans.index') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 5h18v16H3zM3 10h18M9 10v11M15 10v11M8 3v4M16 3v4"/></svg>
                    Semaine type
                </a>
            </li>

            {{-- Liens visibles uniquement par l'admin --}}
            @if (Auth::user()->isAdmin())
                <li class="sidebar__section">Catalogue</li>
                <li>
                    <a class="sidebar__link {{ request()->routeIs('admin.exercises.*') ? 'is-active' : '' }}" href="{{ route('admin.exercises.index') }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 10h3v4H3zM18 10h3v4h-3zM6 8h2v8H6zM16 8h2v8h-2zM8 12h8"/></svg>
                        Exercices
                    </a>
                </li>
                <li>
                    <a class="sidebar__link {{ request()->routeIs('admin.skills.*') ? 'is-active' : '' }}" href="{{ route('admin.skills.index') }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 20h4v-6H4zM10 20h4V9h-4zM16 20h4V4h-4z"/></svg>
                        Skills
                    </a>
                </li>
                <li>
                    <a class="sidebar__link {{ request()->routeIs('admin.foods.*') ? 'is-active' : '' }}" href="{{ route('admin.foods.index') }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 7c-2-3-7-2.5-7 2.5C5 15 9 21 12 19c3 2 7-4 7-9.5S14 4 12 7zM12 7c0-2 1-3.5 3-4"/></svg>
                        Aliments
                    </a>
                </li>
                <li class="sidebar__section">Administration</li>
                <li>
                    <a class="sidebar__link {{ request()->routeIs('admin.users.*') ? 'is-active' : '' }}" href="{{ route('admin.users.index') }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="9" cy="8" r="3.5"/><path d="M2 20c0-3.5 3-5.5 7-5.5s7 2 7 5.5M16 4.5a3.5 3.5 0 0 1 0 7M22 20c0-3-2-5-5-5.4"/></svg>
                        Comptes
                    </a>
                </li>
            @endif
        </ul>

        <ul class="sidebar__list">
            <li class="sidebar__user">
                <p class="sidebar__user-name">{{ Auth::user()->name }}</p>
                <p class="sidebar__user-email">{{ Auth::user()->email }}</p>
            </li>
            <li>
                <a class="sidebar__link {{ request()->routeIs('profile.*') ? 'is-active' : '' }}" href="{{ route('profile.edit') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg>
                    Mon profil
                </a>
            </li>
            <li>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="sidebar__link" type="submit">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M9 21H5V3h4M16 17l5-5-5-5M21 12H9"/></svg>
                        Déconnexion
                    </button>
                </form>
            </li>
        </ul>
    </div>
</nav>
