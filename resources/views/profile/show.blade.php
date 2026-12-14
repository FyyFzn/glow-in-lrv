@php
    $profile = $user->profile;
    $avatar = $profile?->profile_pic ?: asset('assets/IMG/jaki.jpg');
    $cover = $profile?->header_pic ?: asset('assets/IMG/bareng.jpg');
    $displayName = $user->name ?: $user->username;
@endphp

<x-app-layout>
    @push('styles')
        <link rel="stylesheet" href="{{ asset('assets/CSS/profile.css') }}">
    @endpush

    <header class="top-header">
        <label for="menu-toggle" class="menu-toggle-btn" aria-label="Buka Menu">
            <i class="fa-solid fa-bars"></i>
        </label>
        <h1>Profile</h1>
    </header>

    <div class="container profile-page">
        <section class="profile-card">
            <div class="profile-cover" style="background-image: url('{{ $cover }}');"></div>

            <div class="profile-inner">
                <div class="profile-header">
                    <img src="{{ $avatar }}" alt="{{ $displayName }}" class="avatar-large">

                    <div class="profile-info">
                        <div class="profile-name-row">
                            <h1 class="profile-name">{{ $displayName }}</h1>
                        </div>
                        <div class="profile-handle">{{ '@' . $user->username }}</div>
                    </div>

                    <div class="profile-actions">
                        @if ($isOwnProfile)
                            <a href="{{ route('profile.edit') }}" class="btn submit edit-profile-btn">Edit Profile</a>
                        @elseif ($isFollowing)
                            <form action="{{ route('profile.unfollow', $user->username) }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn follow-btn">Following</button>
                            </form>
                        @else
                            <form action="{{ route('profile.follow', $user->username) }}" method="POST">
                                @csrf
                                <button type="submit" class="btn submit follow-btn">Follow</button>
                            </form>
                        @endif
                    </div>
                </div>

                @if ($profile?->bio)
                    <p class="profile-bio">{{ $profile->bio }}</p>
                @endif

                <div class="profile-meta">
                    @if ($profile?->location)
                        <span><i class="fa-solid fa-location-dot"></i> {{ $profile->location }}</span>
                    @endif
                    <span><i class="fa-regular fa-calendar"></i> Joined {{ $user->created_at->format('F Y') }}</span>
                </div>

                <div class="profile-stats">
                    <div class="stat">
                        <strong>{{ number_format($user->posts_count) }}</strong>
                        <span>{{ Str::plural('Post', $user->posts_count) }}</span>
                    </div>
                    <button type="button" class="stat follow-stat" data-follow-modal-open="followers" aria-haspopup="dialog">
                        <strong id="followers-count">{{ number_format($user->followers_count) }}</strong>
                        <span>{{ Str::plural('Follower', $user->followers_count) }}</span>
                    </button>
                    <button type="button" class="stat follow-stat" data-follow-modal-open="following" aria-haspopup="dialog">
                        <strong id="following-count">{{ number_format($user->following_count) }}</strong>
                        <span>Following</span>
                    </button>
                </div>
            </div>

            <nav class="profile-tabs">
                <a href="{{ route('profile.show', ['user' => $user->username, 'tab' => 'posts']) }}"
                   class="profile-tab {{ $tab === 'posts' ? 'active' : '' }}">Posts</a>
                <a href="{{ route('profile.show', ['user' => $user->username, 'tab' => 'replies']) }}"
                   class="profile-tab {{ $tab === 'replies' ? 'active' : '' }}">Replies</a>
                <a href="{{ route('profile.show', ['user' => $user->username, 'tab' => 'media']) }}"
                   class="profile-tab {{ $tab === 'media' ? 'active' : '' }}">Media</a>
                <a href="{{ route('profile.show', ['user' => $user->username, 'tab' => 'likes']) }}"
                   class="profile-tab {{ $tab === 'likes' ? 'active' : '' }}">Likes</a>
            </nav>
        </section>

        @if ($tab === 'posts')
            @forelse ($posts as $post)
                <article class="tweet-card">
                    <div class="post-header">
                        <img src="{{ $post->user->profile_pic ?: asset('assets/IMG/jaki.jpg') }}" class="avatar" alt="Avatar">
                        <div class="post-user-info">
                            <div class="name">{{ $post->user->name ?: $post->user->username }}</div>
                            <div class="handle">{{ '@' . $post->user->username }} • {{ $post->created_at->diffForHumans() }}</div>
                        </div>
                    </div>

                    <p class="post-body" style="margin-top: 10px;">{!! nl2br(e($post->content)) !!}</p>

                    <div class="tweet-actions">
                        <div class="item"><i class="fa-regular fa-heart"></i><span>0</span></div>
                        <div class="item"><i class="fa-regular fa-comment"></i><span>{{ $post->comments_count ?? 0 }}</span></div>
                        <div class="item"><i class="fa-solid fa-share-nodes"></i><span>0</span></div>
                    </div>
                </article>
            @empty
                <div class="empty-state">
                    <p>{{ $isOwnProfile ? "You haven't posted anything yet." : 'No posts yet.' }}</p>
                    @if ($isOwnProfile)
                        <a href="{{ route('posts.create') }}" class="btn submit" style="margin-top: 16px;">Create Post</a>
                    @endif
                </div>
            @endforelse
        @elseif ($tab === 'replies')
            @forelse ($replies as $reply)
                <article class="tweet-card reply-card">
                    <div class="reply-context">
                        Replying to
                        <span>{{ $reply->post?->user ? '@' . $reply->post->user->username : 'a post' }}</span>
                        • {{ $reply->created_at->diffForHumans() }}
                    </div>
                    <p class="post-body" style="margin-top: 10px;">{!! nl2br(e($reply->comment_text)) !!}</p>
                    @if ($reply->post)
                        <p class="reply-post-preview">{{ Str::limit($reply->post->content, 160) }}</p>
                    @endif
                </article>
            @empty
                <div class="empty-state">
                    <p>{{ $isOwnProfile ? "You haven't replied to any posts yet." : 'No replies yet.' }}</p>
                </div>
            @endforelse
        @elseif ($tab === 'media')
            <div class="empty-state">
                <p>No media posts yet.</p>
            </div>
        @else
            <div class="empty-state">
                <p>No liked posts to show yet.</p>
            </div>
        @endif
    </div>

    {{-- Modal Followers & Following (Fitur 2) --}}
    <div class="follow-modal-backdrop" id="follow-modal" hidden>
        <div class="follow-modal" role="dialog" aria-modal="true" aria-labelledby="follow-modal-title">
            <div class="follow-modal-header">
                <h2 id="follow-modal-title">Followers</h2>
                <button type="button" class="follow-modal-close" data-follow-modal-close aria-label="Tutup">&times;</button>
            </div>
            <p class="follow-modal-feedback" id="follow-modal-feedback" role="status" aria-live="polite"></p>
            <div class="follow-modal-list" id="follow-modal-list"></div>
        </div>
    </div>

    <script>
        (function () {
            var authId = @json(auth()->id());
            var profileUserId = @json($user->id);
            var isOwnProfile = @json($isOwnProfile);
            var followUrlTemplate = @json(route('profile.follow', ':username'));
            var defaultAvatar = @json(asset('assets/IMG/jaki.jpg'));
            // Data asli dari database (relasi Eloquent), bukan dummy.
            var followers = @json($user->followers->map(fn ($u) => ['id' => $u->id, 'name' => $u->name ?: $u->username, 'username' => $u->username, 'avatar' => $u->profile?->profile_pic ?: asset('assets/IMG/jaki.jpg')])->values());
            var followingList = @json($user->following->map(fn ($u) => ['id' => $u->id, 'name' => $u->name ?: $u->username, 'username' => $u->username, 'avatar' => $u->profile?->profile_pic ?: asset('assets/IMG/jaki.jpg')])->values());
            // Akun yang sudah diikuti user yang sedang login (untuk status tombol).
            var myFollowingIds = @json(auth()->user() ? auth()->user()->following->pluck('id')->values() : []);
            var myFollowing = new Set(myFollowingIds);

            var modal = document.getElementById('follow-modal');
            var title = document.getElementById('follow-modal-title');
            var list = document.getElementById('follow-modal-list');
            var feedback = document.getElementById('follow-modal-feedback');
            var attendeesCountEl = document.getElementById('followers-count');
            var followingCountEl = document.getElementById('following-count');
            var csrf = document.querySelector('meta[name="csrf-token"]').content;

            function formatCount(n) { return n.toLocaleString('id-ID'); }
            function readCount(el) { return parseInt((el.textContent || '0').replace(/[^0-9]/g, ''), 10) || 0; }
            function bump(el, delta) { if (el) el.textContent = formatCount(Math.max(0, readCount(el) + delta)); }
            function setFeedback(msg, ok) {
                feedback.textContent = msg || '';
                feedback.className = 'follow-modal-feedback' + (msg ? (ok ? ' is-success' : ' is-error') : '');
            }

            function urlFor(username) { return followUrlTemplate.replace(':username', encodeURIComponent(username)); }

            function requestFollow(username, follow) {
                var body = new FormData();
                if (!follow) body.append('_method', 'DELETE');
                body.append('_token', csrf);
                return fetch(urlFor(username), {
                    method: 'POST',
                    body: body,
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
            }

            function renderItem(person, mode, btn) {
                var row = document.createElement('div');
                row.className = 'follow-user-item';
                row.dataset.userId = person.id;
                row.dataset.username = person.username;
                var followed = myFollowing.has(person.id);
                btn.textContent = followed ? 'Followed' : 'Follow';
                btn.className = 'follow-toggle-btn ' + (followed ? 'is-followed' : 'is-follow');
                btn.type = 'button';
                if (person.id === authId) btn.hidden = true;
                row.innerHTML = '<img class="follow-user-avatar" alt="">' +
                    '<div class="follow-user-meta"><div class="follow-user-name"></div><div class="follow-user-handle"></div></div>';
                row.querySelector('img').src = person.avatar || defaultAvatar;
                row.querySelector('img').alt = person.name;
                row.querySelector('.follow-user-name').textContent = person.name;
                row.querySelector('.follow-user-handle').textContent = '@' + person.username;
                row.appendChild(btn);
                list.appendChild(row);
            }

            function openModal(mode) {
                setFeedback('');
                title.textContent = mode === 'followers' ? 'Followers' : 'Following';
                list.innerHTML = '';
                var people = mode === 'followers' ? followers : followingList;
                if (!people.length) {
                    var empty = document.createElement('p');
                    empty.className = 'follow-empty-state';
                    empty.textContent = mode === 'followers' ? 'Belum ada followers.' : 'Belum mengikuti siapa pun.';
                    list.appendChild(empty);
                }
                people.forEach(function (person) { renderItem(person, mode, document.createElement('button')); });
                modal.hidden = false;
            }

            function closeModal() { modal.hidden = true; }

            document.querySelectorAll('[data-follow-modal-open]').forEach(function (btn) {
                btn.addEventListener('click', function () { openModal(btn.dataset.followModalOpen); });
            });
            modal.querySelector('[data-follow-modal-close]').addEventListener('click', closeModal);
            modal.addEventListener('click', function (e) { if (e.target === modal) closeModal(); });
            document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !modal.hidden) closeModal(); });

            list.addEventListener('click', function (e) {
                var btn = e.target.closest('.follow-toggle-btn');
                if (!btn || btn.disabled) return;
                var row = btn.closest('.follow-user-item');
                var userId = parseInt(row.dataset.userId, 10);
                var username = row.dataset.username;
                var isFollowingList = title.textContent === 'Following';
                var currentlyFollowing = myFollowing.has(userId);
                var doFollow = !currentlyFollowing;

                if (!doFollow && !window.confirm('Berhenti mengikuti @' + username + '?')) return;

                btn.disabled = true;
                setFeedback('');
                requestFollow(username, doFollow).then(function (response) {
                    if (!response.ok) throw new Error('Request failed');
                    if (doFollow) {
                        myFollowing.add(userId);
                        btn.textContent = 'Followed';
                        btn.className = 'follow-toggle-btn is-followed';
                        setFeedback('Berhasil mengikuti @' + username + '.', true);
                        if (isOwnProfile) bump(followingCountEl, 1);
                        // Jika sedang di daftar Following (mode lain) tidak mungkin terjadi karena semua sudah Followed.
                    } else {
                        myFollowing.delete(userId);
                        setFeedback('Berhasil berhenti mengikuti @' + username + '.', true);
                        if (isFollowingList) {
                            row.remove();
                            followingList = followingList.filter(function (p) { return p.id !== userId; });
                            if (isOwnProfile) bump(followingCountEl, -1);
                        } else {
                            btn.textContent = 'Follow';
                            btn.className = 'follow-toggle-btn is-follow';
                        }
                    }
                }).catch(function () {
                    setFeedback('Gagal ' + (doFollow ? 'mengikuti' : 'berhenti mengikuti') + ' @' + username + '. Coba lagi.', false);
                }).then(function () { btn.disabled = false; });
            });
        })();
    </script>
</x-app-layout>
