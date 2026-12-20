<x-layouts.app title="Profil Saya">

    <h2 class="text-2xl font-bold text-slate-800 mb-6">Profil Saya</h2>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- Informasi Akun --}}
        <div class="card bg-base-100 shadow-md rounded-2xl border border-slate-200 h-fit">
            <div class="card-body p-6">
                <div class="flex items-center gap-4 mb-4">
                    <div class="w-14 h-14 rounded-full bg-primary text-white flex items-center justify-center text-xl font-bold">
                        {{ strtoupper(substr($user->nama, 0, 1)) }}
                    </div>
                    <div>
                        <div class="font-bold text-slate-800">{{ $user->nama }}</div>
                        <span class="inline-block mt-1 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider rounded-md bg-indigo-100 text-indigo-700">{{ $user->role }}</span>
                    </div>
                </div>
                <dl class="text-sm flex flex-col gap-3">
                    <div><dt class="text-slate-500">Email</dt><dd class="font-medium text-slate-800 break-all">{{ $user->email }}</dd></div>
                    @if($user->role === 'pasien')
                    <div><dt class="text-slate-500">No. Rekam Medis</dt><dd class="font-medium text-slate-800">{{ $user->no_rm ?? '-' }}</dd></div>
                    @endif
                    @if($user->role === 'dokter')
                    <div><dt class="text-slate-500">Poli</dt><dd class="font-medium text-slate-800">{{ $user->poli->nama_poli ?? '-' }}</dd></div>
                    @endif
                    <div><dt class="text-slate-500">No. HP</dt><dd class="font-medium text-slate-800">{{ $user->no_hp ?? '-' }}</dd></div>
                </dl>
            </div>
        </div>

        {{-- Ganti Password --}}
        <div class="card bg-base-100 shadow-md rounded-2xl border border-slate-200 lg:col-span-2">
            <div class="card-body p-0">
                <div class="px-6 py-4 border-b border-slate-200">
                    <h3 class="font-bold text-slate-800"><i class="fas fa-key mr-1 text-slate-400"></i> Ganti Password</h3>
                </div>

                <form action="{{ route('profile.password.update') }}" method="POST" class="px-6 py-6 flex flex-col gap-5" novalidate>
                    @csrf
                    @method('PUT')

                    @php
                        $fields = [
                            ['current_password', 'Password Lama', 'current-password'],
                            ['password', 'Password Baru', 'new-password'],
                            ['password_confirmation', 'Konfirmasi Password Baru', 'new-password'],
                        ];
                    @endphp

                    @foreach($fields as [$name, $label, $autocomplete])
                    <div>
                        <label for="{{ $name }}" class="block text-sm font-semibold text-slate-700 mb-1">
                            {{ $label }} <span class="text-red-500">*</span>
                        </label>
                        <input type="password" id="{{ $name }}" name="{{ $name }}" autocomplete="{{ $autocomplete }}"
                            class="w-full px-4 py-2 border-2 rounded-lg focus:border-primary focus:outline-none @error($name) border-red-500 @enderror">
                        @error($name)
                        <p class="text-xs text-red-500 mt-1"><i class="fas fa-circle-exclamation mr-1"></i>{{ $message }}</p>
                        @enderror
                        @if($name === 'password')
                        <p class="text-xs text-slate-400 mt-1">Minimal 8 karakter dan berbeda dari password lama.</p>
                        @endif
                    </div>
                    @endforeach

                    <div>
                        <button type="submit" class="px-6 py-2.5 rounded-xl bg-primary hover:bg-primary/90 text-white font-semibold text-sm transition">
                            <i class="fas fa-save mr-1"></i> Simpan Password
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>

</x-layouts.app>