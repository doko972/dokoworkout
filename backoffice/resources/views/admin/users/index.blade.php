<x-app-layout>
    <x-slot name="header">
        <h1>Comptes</h1>
    </x-slot>

    <section class="card">
        <div class="table-wrapper">
            <table class="table">
                <thead>
                    <tr>
                        <th>Nom et e-mail</th>
                        <th>Rôle</th>
                        <th>Programmes</th>
                        <th>Séances</th>
                        <th>Dernière séance</th>
                        <th>Statut</th>
                        <th><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $user)
                        <tr>
                            <td>{{ $user->name }}<br><span class="text-muted">{{ $user->email }}</span></td>
                            <td>{{ $user->isAdmin() ? 'Admin' : 'Utilisateur' }}</td>
                            <td>{{ $user->programs_count }}</td>
                            <td>{{ $user->workout_logs_count }}</td>
                            <td>{{ $user->workout_logs_max_performed_on ? \Illuminate\Support\Carbon::parse($user->workout_logs_max_performed_on)->translatedFormat('j F Y') : '—' }}</td>
                            <td>{{ $user->isDisabled() ? 'Désactivé' : 'Actif' }}</td>
                            <td class="table__actions">
                                {{-- Pas d'action sur son propre compte --}}
                                @unless ($user->is(auth()->user()))
                                    <form method="POST" action="{{ route('admin.users.toggle', $user) }}"
                                          @unless ($user->isDisabled()) onsubmit="return confirm('Désactiver le compte de « {{ $user->name }} » ? Il sera déconnecté du site et de l\'app.')" @endunless>
                                        @csrf
                                        <button class="link {{ $user->isDisabled() ? '' : 'link--danger' }}" type="submit">
                                            {{ $user->isDisabled() ? 'Réactiver' : 'Désactiver' }}
                                        </button>
                                    </form>
                                @endunless
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</x-app-layout>
