{{-- Menu latéral du back-office. Alpine.js gère l'ouverture du menu sur mobile (open). --}}
<nav class="sidebar" x-data="{ open: false }" aria-label="Navigation principale">
    <div class="sidebar__bar">
        <a class="sidebar__logo" href="{{ route('dashboard') }}">DokoWorkout</a>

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
