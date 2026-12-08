<x-filament-panels::page>
    <div class="space-y-5">
        {{-- Top Switcher Bar: Sosial Hub & Grup Chat Komunitas --}}
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#D4AF37]/30 px-5 py-3.5 shadow-sm"
             style="background: linear-gradient(135deg, #041428 0%, #061E3A 60%, #0a2d57 100%); color: #FFFFFF;">
            <div>
                <h2 class="text-base sm:text-lg font-extrabold text-[#F4D57B]">✨ Sosial Hub MIQANS</h2>
                <p class="text-xs text-slate-300">Bagikan inspirasi, karya, diskusi, dan ikuti Mentor, Kreator, serta sahabat MIQANS lainnya.</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ url('/miqans/community') }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-white/10 hover:bg-white/20 text-white border border-white/15 transition">
                    💬 Buka Grup Chat
                </a>
                <span class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-extrabold bg-[#D4AF37] text-[#041428]">
                    ✨ Sosial Hub
                </span>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- Main Feed Column --}}
            <div class="lg:col-span-8 space-y-5">
                {{-- Composer Card --}}
                <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] shadow-sm p-5">
                    <form wire:submit="createPost" class="space-y-4">
                        <div class="flex items-start gap-3">
                            @if($currentUser->avatar_url)
                                <img src="{{ $currentUser->avatar_url }}" alt="{{ $currentUser->name }}"
                                     class="w-10 h-10 rounded-full object-cover ring-2 ring-[#D4AF37]/50 shrink-0">
                            @else
                                <div class="w-10 h-10 rounded-full flex items-center justify-center text-xs font-extrabold shrink-0 bg-[#061E3A] text-[#F4D57B] ring-2 ring-[#D4AF37]/50">
                                    {{ $currentUser->initials() }}
                                </div>
                            @endif

                            <div class="flex-1 space-y-3">
                                <textarea wire:model="postContent"
                                          rows="3"
                                          placeholder="Apa inspirasi, progres belajar, atau karya yang ingin Anda bagikan hari ini?"
                                          class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428]/70 px-4 py-3 text-sm text-slate-800 dark:text-white focus:border-[#D4AF37] focus:ring-[#D4AF37]"></textarea>
                                @error('postContent')
                                    <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                @enderror

                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <select wire:model="postCategory"
                                                class="rounded-xl border border-slate-200 dark:border-white/15 bg-white dark:bg-[#041428] text-xs font-bold px-3 py-2 text-slate-700 dark:text-slate-200 focus:border-[#D4AF37]">
                                            @foreach(\App\Models\SocialPost::CATEGORIES as $catKey => $catLabel)
                                                <option value="{{ $catKey }}">#{{ $catLabel }}</option>
                                            @endforeach
                                        </select>

                                        <label class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border border-slate-200 dark:border-white/15 text-xs font-bold text-slate-600 dark:text-slate-300 hover:border-[#D4AF37] cursor-pointer transition">
                                            <span>🖼️ Tambah Gambar</span>
                                            <input type="file" wire:model="postImage" accept="image/*" class="hidden">
                                        </label>

                                        @if($postImage)
                                            <span class="text-xs font-semibold text-emerald-600 dark:text-emerald-400">
                                                ✓ Gambar siap diunggah
                                            </span>
                                        @endif
                                    </div>

                                    <button type="submit"
                                            wire:loading.attr="disabled"
                                            class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-xl text-xs font-extrabold shadow transition hover:brightness-110"
                                            style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                                        <span>Terbitkan Postingan</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>

                {{-- Filter Tabs & Search --}}
                <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-3.5 shadow-sm flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-1.5">
                        @foreach(['all' => 'Semua Feed', 'following' => 'Mengikuti (Subscribed)', 'popular' => 'Populer'] as $tKey => $tLabel)
                            <button type="button"
                                    wire:click="setTab('{{ $tKey }}')"
                                    class="px-3.5 py-2 rounded-xl text-xs font-bold transition {{ $feedTab === $tKey ? 'bg-[#061E3A] text-[#F4D57B] shadow-sm dark:bg-[#D4AF37] dark:text-[#041428]' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-white/10' }}">
                                {{ $tLabel }}
                            </button>
                        @endforeach
                    </div>

                    <div class="flex items-center gap-2 flex-1 sm:flex-initial">
                        <select wire:model.live="categoryFilter"
                                class="rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] text-xs font-semibold px-2.5 py-2 text-slate-700 dark:text-slate-200">
                            <option value="all">Semua Tag</option>
                            @foreach(\App\Models\SocialPost::CATEGORIES as $catKey => $catLabel)
                                <option value="{{ $catKey }}">#{{ $catLabel }}</option>
                            @endforeach
                        </select>

                        <input type="search"
                               wire:model.live.debounce.300ms="search"
                               placeholder="Cari feed atau nama..."
                               class="w-full sm:w-48 rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-3 py-2 text-xs text-slate-800 dark:text-white focus:border-[#D4AF37]">
                    </div>
                </div>

                {{-- Posts Stream --}}
                @forelse($posts as $post)
                    @php
                        $author = $post->user;
                        $badge = $post->authorBadge();
                        $isLiked = $post->isLikedBy($currentUser);
                        $isOwnPost = (int) $post->user_id === (int) $currentUser->id;
                        $isFollowingAuthor = in_array($post->user_id, $followingIds, true);
                        $subCount = (int) ($subscriberCounts[$post->user_id] ?? 0);
                        $commentsOpen = (bool) ($openComments[$post->id] ?? false);
                        $postUrl = url('/miqans/social-hub#post-' . $post->id);
                        $waShareText = urlencode(($author?->name ?? 'MIQANS') . ' di Sosial Hub MIQANS: "' . \Illuminate\Support\Str::limit($post->content, 120) . '" ' . $postUrl);
                    @endphp

                    <article id="post-{{ $post->id }}"
                             class="rounded-2xl border {{ $post->is_pinned ? 'border-[#D4AF37]/60 ring-1 ring-[#D4AF37]/30' : 'border-slate-200 dark:border-white/10' }} bg-white dark:bg-[#061E3A] shadow-sm overflow-hidden">
                        <div class="p-5 space-y-4">
                            {{-- Post Header --}}
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    @if($author?->avatar_url)
                                        <img src="{{ $author->avatar_url }}" alt="{{ $author->name }}"
                                             class="w-11 h-11 rounded-full object-cover ring-2 ring-[#D4AF37]/50 shrink-0">
                                    @else
                                        <div class="w-11 h-11 rounded-full flex items-center justify-center text-xs font-extrabold shrink-0 bg-[#061E3A] text-[#F4D57B] ring-2 ring-[#D4AF37]/50">
                                            {{ $author?->initials() ?? 'M' }}
                                        </div>
                                    @endif

                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="font-extrabold text-sm text-[#061E3A] dark:text-white truncate">
                                                {{ $author?->name ?? 'Anggota MIQANS' }}
                                            </span>
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $badge['classes'] }}">
                                                {{ $badge['label'] }}
                                            </span>
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#D4AF37]/15 text-[#9A7412] dark:text-[#F4D57B]">
                                                #{{ $post->category }}
                                            </span>
                                            @if($post->is_pinned)
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">
                                                    📌 Pinned
                                                </span>
                                            @endif
                                        </div>
                                        <div class="text-[11px] text-slate-400 mt-0.5">
                                            {{ $post->created_at?->diffForHumans() }} • {{ $subCount }} Subscriber
                                        </div>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2 shrink-0">
                                    @if(! $isOwnPost && $author)
                                        <button type="button"
                                                wire:click="toggleFollow({{ $author->id }})"
                                                class="px-3 py-1.5 rounded-full text-[11px] font-extrabold transition {{ $isFollowingAuthor ? 'bg-slate-100 dark:bg-white/10 text-slate-700 dark:text-slate-200 border border-slate-300 dark:border-white/20' : 'bg-[#061E3A] text-[#F4D57B] hover:bg-[#D4AF37] hover:text-[#041428]' }}">
                                            {{ $isFollowingAuthor ? '✓ Mengikuti' : '+ Subscribe' }}
                                        </button>
                                    @endif

                                    @if($isAdmin)
                                        <button type="button"
                                                wire:click="togglePin({{ $post->id }})"
                                                title="{{ $post->is_pinned ? 'Lepas Sematan' : 'Sematkan Postingan' }}"
                                                class="px-2 py-1 rounded-lg text-[11px] font-bold text-amber-700 dark:text-amber-300 hover:bg-amber-50 dark:hover:bg-white/10">
                                            {{ $post->is_pinned ? 'Unpin' : 'Pin' }}
                                        </button>
                                    @endif

                                    @if($isAdmin || $isOwnPost)
                                        <button type="button"
                                                wire:click="deletePost({{ $post->id }})"
                                                class="px-2 py-1 rounded-lg text-[11px] font-bold text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-white/10">
                                            Hapus
                                        </button>
                                    @endif
                                </div>
                            </div>

                            {{-- Post Body --}}
                            <div class="text-sm text-slate-700 dark:text-slate-100 leading-relaxed whitespace-pre-line break-words">
                                {{ $post->content }}
                            </div>

                            @if($post->imageUrl())
                                <div class="rounded-2xl overflow-hidden border border-slate-200 dark:border-white/10 bg-slate-50 dark:bg-[#041428]">
                                    <img src="{{ $post->imageUrl() }}" alt="Lampiran Postingan"
                                         class="w-full max-h-[420px] object-cover">
                                </div>
                            @endif

                            {{-- Action Bar: Like, Comment, Share --}}
                            <div class="pt-3 border-t border-slate-100 dark:border-white/10 flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <button type="button"
                                            wire:click="toggleLike({{ $post->id }})"
                                            class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl text-xs font-bold transition {{ $isLiked ? 'bg-rose-50 text-rose-600 dark:bg-rose-500/20 dark:text-rose-300 border border-rose-200 dark:border-rose-500/30' : 'bg-slate-50 dark:bg-white/5 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-white/10' }}">
                                        <span>{{ $isLiked ? '❤️' : '🤍' }}</span>
                                        <span>Like</span>
                                        <span class="font-extrabold">({{ $post->likes_count }})</span>
                                    </button>

                                    <button type="button"
                                            wire:click="toggleComments({{ $post->id }})"
                                            class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl text-xs font-bold bg-slate-50 dark:bg-white/5 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-white/10 transition">
                                        <span>💬</span>
                                        <span>Komentar</span>
                                        <span class="font-extrabold">({{ $post->comments_count }})</span>
                                    </button>
                                </div>

                                <div class="flex items-center gap-1.5" x-data="{ copied: false }">
                                    <button type="button"
                                            @click="navigator.clipboard?.writeText('{{ $postUrl }}'); copied = true; setTimeout(() => copied = false, 2000); $wire.recordShare({{ $post->id }})"
                                            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl text-xs font-bold bg-slate-50 dark:bg-white/5 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-white/10 transition">
                                        <span>🔗</span>
                                        <span x-text="copied ? 'Tersalin!' : 'Salin Link'">Salin Link</span>
                                        <span class="opacity-70">({{ $post->shares_count }})</span>
                                    </button>

                                    <a href="https://wa.me/?text={{ $waShareText }}"
                                       target="_blank"
                                       rel="noopener noreferrer"
                                       wire:click="recordShare({{ $post->id }})"
                                       class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl text-xs font-bold bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 hover:bg-emerald-100 transition">
                                        <span>📲 WA</span>
                                    </a>
                                </div>
                            </div>
                        </div>

                        {{-- Comments Drawer --}}
                        @if($commentsOpen)
                            <div class="px-5 py-4 bg-slate-50/80 dark:bg-[#041428]/70 border-t border-slate-100 dark:border-white/10 space-y-3">
                                @forelse($post->comments as $comment)
                                    <div class="flex items-start gap-2.5">
                                        @if($comment->user?->avatar_url)
                                            <img src="{{ $comment->user->avatar_url }}" alt="{{ $comment->user->name }}"
                                                 class="w-7 h-7 rounded-full object-cover shrink-0">
                                        @else
                                            <div class="w-7 h-7 rounded-full flex items-center justify-center text-[10px] font-extrabold bg-[#061E3A] text-[#F4D57B] shrink-0">
                                                {{ $comment->user?->initials() ?? 'M' }}
                                            </div>
                                        @endif
                                        <div class="flex-1 rounded-2xl bg-white dark:bg-[#061E3A] border border-slate-200/80 dark:border-white/10 px-3.5 py-2">
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="text-xs font-extrabold text-[#061E3A] dark:text-white">{{ $comment->user?->name ?? 'MIQANS' }}</span>
                                                <span class="text-[10px] text-slate-400">{{ $comment->created_at?->diffForHumans() }}</span>
                                            </div>
                                            <p class="mt-1 text-xs text-slate-700 dark:text-slate-200 leading-relaxed">{{ $comment->body }}</p>
                                        </div>
                                    </div>
                                @empty
                                    <p class="text-xs text-slate-400 text-center py-2">Belum ada komentar. Jadilah yang pertama berkomentar!</p>
                                @endforelse

                                <form wire:submit="addComment({{ $post->id }})" class="flex items-center gap-2 pt-1">
                                    <input type="text"
                                           wire:model="commentBodies.{{ $post->id }}"
                                           placeholder="Tulis komentar Anda..."
                                           class="flex-1 rounded-xl border border-slate-200 dark:border-white/15 bg-white dark:bg-[#061E3A] px-3.5 py-2 text-xs text-slate-800 dark:text-white focus:border-[#D4AF37]">
                                    <button type="submit"
                                            class="px-4 py-2 rounded-xl text-xs font-extrabold bg-[#061E3A] text-[#F4D57B] hover:bg-[#D4AF37] hover:text-[#041428] transition">
                                        Kirim
                                    </button>
                                </form>
                            </div>
                        @endif
                    </article>
                @empty
                    <div class="rounded-2xl border border-dashed border-slate-300 dark:border-white/15 bg-white dark:bg-[#061E3A] p-12 text-center">
                        <div class="text-3xl mb-2">✨</div>
                        <h3 class="text-sm font-extrabold text-[#061E3A] dark:text-white">Belum ada postingan di tab ini</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-300 mt-1">
                            {{ $feedTab === 'following' ? 'Anda belum mengikuti (Subscribe) pengguna yang memiliki postingan. Coba ikuti Mentor/Kreator di sidebar kanan!' : 'Mulai bagikan inspirasi pertama Anda di Sosial Hub MIQANS.' }}
                        </p>
                    </div>
                @endforelse
            </div>

            {{-- Right Sidebar (Desktop) --}}
            <aside class="lg:col-span-4 space-y-5">
                {{-- User Profile Summary Card --}}
                <div class="rounded-2xl border border-[#D4AF37]/30 bg-white dark:bg-[#061E3A] shadow-sm overflow-hidden">
                    <div class="h-16" style="background: linear-gradient(135deg, #041428 0%, #061E3A 60%, #D4AF37 160%);"></div>
                    <div class="px-5 pb-5 -mt-8">
                        <div class="flex items-end gap-3">
                            @if($currentUser->avatar_url)
                                <img src="{{ $currentUser->avatar_url }}" alt="{{ $currentUser->name }}"
                                     class="w-16 h-16 rounded-full object-cover ring-4 ring-white dark:ring-[#061E3A] shadow-md">
                            @else
                                <div class="w-16 h-16 rounded-full flex items-center justify-center text-lg font-black bg-[#061E3A] text-[#F4D57B] ring-4 ring-white dark:ring-[#061E3A] shadow-md">
                                    {{ $currentUser->initials() }}
                                </div>
                            @endif
                            <div class="pb-1 min-w-0">
                                <h3 class="font-extrabold text-sm text-[#061E3A] dark:text-white truncate">{{ $currentUser->name }}</h3>
                                <p class="text-[11px] text-slate-500 dark:text-slate-300 truncate">{{ $currentUser->nim ?: $currentUser->email }}</p>
                            </div>
                        </div>

                        <div class="mt-4 grid grid-cols-3 gap-2 text-center">
                            <div class="rounded-xl bg-slate-50 dark:bg-white/5 p-2.5">
                                <div class="text-base font-black text-[#061E3A] dark:text-[#F4D57B]">{{ $myStats['posts'] }}</div>
                                <div class="text-[10px] font-bold uppercase text-slate-400">Post</div>
                            </div>
                            <div class="rounded-xl bg-slate-50 dark:bg-white/5 p-2.5">
                                <div class="text-base font-black text-[#061E3A] dark:text-[#F4D57B]">{{ $myStats['following'] }}</div>
                                <div class="text-[10px] font-bold uppercase text-slate-400">Mengikuti</div>
                            </div>
                            <div class="rounded-xl bg-slate-50 dark:bg-white/5 p-2.5">
                                <div class="text-base font-black text-[#061E3A] dark:text-[#F4D57B]">{{ $myStats['subscribers'] }}</div>
                                <div class="text-[10px] font-bold uppercase text-slate-400">Subscriber</div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Recommended Mentors / Creators / MIQANS to Subscribe --}}
                <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] shadow-sm p-5 space-y-4">
                    <div>
                        <h3 class="text-sm font-extrabold text-[#061E3A] dark:text-white">🌟 Rekomendasi untuk Di-Subscribe</h3>
                        <p class="text-[11px] text-slate-500 dark:text-slate-300 mt-0.5">Ikuti Mentor, Kreator, dan sahabat MIQANS aktif.</p>
                    </div>

                    <div class="space-y-3">
                        @forelse($recommendedUsers as $rec)
                            @php
                                $isSub = in_array($rec->id, $followingIds, true);
                                $recRole = $rec->hasRole('mentor') ? 'Mentor' : ($rec->hasRole('creator') ? 'Kreator' : ($rec->alumniProfile ? 'Alumni' : 'MIQANS'));
                            @endphp
                            <div class="flex items-center justify-between gap-2.5">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    @if($rec->avatar_url)
                                        <img src="{{ $rec->avatar_url }}" alt="{{ $rec->name }}"
                                             class="w-9 h-9 rounded-full object-cover ring-2 ring-[#D4AF37]/40 shrink-0">
                                    @else
                                        <div class="w-9 h-9 rounded-full flex items-center justify-center text-[11px] font-extrabold bg-[#061E3A] text-[#F4D57B] shrink-0">
                                            {{ $rec->initials() }}
                                        </div>
                                    @endif
                                    <div class="min-w-0">
                                        <div class="text-xs font-extrabold text-[#061E3A] dark:text-white truncate">{{ $rec->name }}</div>
                                        <div class="text-[10px] text-slate-400 truncate">{{ $recRole }} • {{ $rec->followers_count }} Subscriber</div>
                                    </div>
                                </div>

                                <button type="button"
                                        wire:click="toggleFollow({{ $rec->id }})"
                                        class="shrink-0 px-3 py-1 rounded-full text-[11px] font-extrabold transition {{ $isSub ? 'bg-slate-100 dark:bg-white/10 text-slate-600 dark:text-slate-200' : 'bg-[#D4AF37] text-[#041428] hover:brightness-110' }}">
                                    {{ $isSub ? 'Mengikuti' : 'Subscribe' }}
                                </button>
                            </div>
                        @empty
                            <p class="text-xs text-slate-400">Belum ada rekomendasi pengguna lain.</p>
                        @endforelse
                    </div>
                </div>
            </aside>
        </div>
    </div>
</x-filament-panels::page>
