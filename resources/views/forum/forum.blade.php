@extends('layouts.app')

@php
    $categoryStyles = [
        'General' => ['fa-compass', 'cat-blue'],
        'Anime' => ['fa-tv', 'cat-cyan'],
        'Manga' => ['fa-book-open', 'cat-purple'],
        'Release Discussion' => ['fa-bolt', 'cat-amber'],
        'Recommendations' => ['fa-wand-magic-sparkles', 'cat-emerald'],
        'Site Feedback' => ['fa-lightbulb', 'cat-rose'],
    ];
    $totalAllThreads = (int) ($stats['threads'] ?? $threads->count());
@endphp

@section('content')
<div class="forum-page py-4 py-md-5">
  <div class="container">

    <!-- 1. COMMUNITY HERO HEADER -->
    <section class="forum-hero-card mb-4">
      <div class="forum-hero-main">
        <div class="eyebrow">OTAKU COMMUNITY</div>
        <h1 class="forum-hero-title">Forum Diskusi &amp; Komunitas</h1>
        <p class="forum-hero-sub">Bahas episode terbaru, minta rekomendasi tontonan, ulas manga favorit, atau bagikan pendapatmu bersama sesama penggemar.</p>
        <div class="forum-hero-stats">
          <span class="forum-stat-pill"><i class="fa-regular fa-message"></i> <strong>{{ $totalAllThreads }}</strong> Diskusi</span>
          <span class="forum-stat-pill"><i class="fa-regular fa-comments"></i> <strong>{{ (int) ($stats['replies'] ?? 0) }}</strong> Balasan</span>
          <span class="forum-stat-pill"><i class="fa-solid fa-tags"></i> <strong>{{ (int) ($stats['categories'] ?? $categories->count()) }}</strong> Topik</span>
        </div>
      </div>

      <div class="forum-hero-cta">
        @if (auth()->check())
          <button class="btn btn-primary forum-new-btn" type="button" data-bs-toggle="modal" data-bs-target="#threadModal">
            <i class="fa-solid fa-pen-to-square"></i>
            <span>Buat Thread Baru</span>
          </button>
        @else
          <a class="btn btn-primary forum-new-btn" href="{{ route('login') }}">
            <i class="fa-solid fa-right-to-bracket"></i>
            <span>Login untuk Diskusi</span>
          </a>
        @endif
      </div>
    </section>

    <!-- 2. INTERACTIVE CATEGORY FILTER CARDS -->
    <section class="mb-4" aria-label="Kategori forum">
      <div class="forum-cat-strip">
        <a href="{{ route('forum', array_filter(['q' => $search !== '' ? $search : null, 'sort' => $sort !== 'latest' ? $sort : null])) }}"
           class="forum-cat-card {{ $activeCategory === 0 ? 'is-active' : '' }}">
          <div class="forum-cat-icon cat-slate"><i class="fa-solid fa-layer-group"></i></div>
          <div class="forum-cat-info">
            <div class="forum-cat-top">
              <strong>Semua Topik</strong>
              <span class="forum-cat-count">{{ $totalAllThreads }}</span>
            </div>
            <p>Tampilkan seluruh diskusi aktif dari semua kategori.</p>
          </div>
        </a>

        @foreach ($categories as $c)
          @php [$icon, $tone] = $categoryStyles[$c->name] ?? ['fa-comments', 'cat-blue']; @endphp
          <a href="{{ route('forum', array_filter(['category' => (int) $c->id, 'q' => $search !== '' ? $search : null, 'sort' => $sort !== 'latest' ? $sort : null])) }}"
             class="forum-cat-card {{ $activeCategory === (int) $c->id ? 'is-active' : '' }}">
            <div class="forum-cat-icon {{ $tone }}"><i class="fa-solid {{ $icon }}"></i></div>
            <div class="forum-cat-info">
              <div class="forum-cat-top">
                <strong>{{ $c->name }}</strong>
                <span class="forum-cat-count">{{ (int) $c->thread_count }}</span>
              </div>
              <p>{{ $c->description }}</p>
            </div>
          </a>
        @endforeach
      </div>
    </section>

    <!-- 3. SEARCH & SORT TOOLBAR -->
    <section class="forum-toolbar mb-3">
      <form class="forum-search-form" method="get" action="{{ route('forum') }}">
        @if ($activeCategory > 0)
          <input type="hidden" name="category" value="{{ $activeCategory }}">
        @endif
        @if ($sort !== 'latest')
          <input type="hidden" name="sort" value="{{ $sort }}">
        @endif
        <div class="forum-search-wrap">
          <i class="fa-solid fa-magnifying-glass"></i>
          <input type="search" name="q" value="{{ $search }}" placeholder="Cari judul atau isi diskusi..." aria-label="Cari diskusi forum">
          @if ($search !== '')
            <a class="forum-search-clear" href="{{ route('forum', array_filter(['category' => $activeCategory ?: null, 'sort' => $sort !== 'latest' ? $sort : null])) }}" title="Hapus pencarian">
              <i class="fa-solid fa-xmark"></i>
            </a>
          @endif
        </div>
      </form>

      <div class="forum-sort-tabs" role="group" aria-label="Urutkan diskusi">
        @foreach (['latest' => ['Terbaru', 'fa-clock'], 'popular' => ['Terpopuler', 'fa-fire'], 'discussed' => ['Ramai Dibalas', 'fa-comments']] as $sortKey => [$sortLabel, $sortIcon])
          <a href="{{ route('forum', array_filter(['category' => $activeCategory ?: null, 'q' => $search !== '' ? $search : null, 'sort' => $sortKey !== 'latest' ? $sortKey : null])) }}"
             class="forum-sort-pill {{ $sort === $sortKey ? 'is-active' : '' }}">
            <i class="fa-solid {{ $sortIcon }}"></i>
            <span>{{ $sortLabel }}</span>
          </a>
        @endforeach
      </div>
    </section>

    <!-- 4. THREAD FEED -->
    <section class="forum-feed" aria-label="Daftar thread">
      @forelse ($threads as $t)
        @php
            $catName = $t->category->name ?? 'General';
            [$catIcon, $catTone] = $categoryStyles[$catName] ?? ['fa-comments', 'cat-blue'];
            $authorName = $t->user->username ?? 'User';
            $isAuthorAdmin = ($t->user->role ?? '') === 'admin';
            $hasVoted = in_array((int) $t->id, $votedThreadIds, true);
            $excerpt = \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) $t->body))), 155);
        @endphp
        <article class="forum-feed-card">
          <!-- Vote Pill -->
          <div class="forum-feed-vote">
            @if (auth()->check())
              <form method="post" action="{{ route('forum.vote') }}" class="m-0">
                @csrf
                <input type="hidden" name="thread_id" value="{{ (int) $t->id }}">
                <input type="hidden" name="redirect" value="forum">
                <button type="submit" class="forum-vote-btn {{ $hasVoted ? 'is-voted' : '' }}" title="{{ $hasVoted ? 'Batalkan upvote' : 'Upvote thread ini' }}">
                  <i class="fa-solid fa-caret-up"></i>
                  <strong>{{ (int) ($t->vote_count ?? 0) }}</strong>
                  <span>votes</span>
                </button>
              </form>
            @else
              <a href="{{ route('login') }}" class="forum-vote-btn" title="Login untuk upvote">
                <i class="fa-solid fa-caret-up"></i>
                <strong>{{ (int) ($t->vote_count ?? 0) }}</strong>
                <span>votes</span>
              </a>
            @endif
          </div>

          <!-- Thread Content Link -->
          <a class="forum-feed-body" href="{{ route('thread', ['id' => (int) $t->id]) }}">
            <div class="forum-feed-badges">
              <span class="forum-cat-badge {{ $catTone }}"><i class="fa-solid {{ $catIcon }}"></i> {{ $catName }}</span>
              @if ($t->media_type && $t->external_id)
                <span class="forum-media-badge"><i class="fa-solid {{ $t->media_type === 'manga' ? 'fa-book-open' : 'fa-film' }}"></i> {{ strtoupper($t->media_type) }} #{{ (int) $t->external_id }}</span>
              @endif
              @if ($t->is_locked)
                <span class="forum-lock-badge"><i class="fa-solid fa-lock"></i> Terkunci</span>
              @endif
            </div>

            <h2 class="forum-feed-title">{{ $t->title }}</h2>
            <p class="forum-feed-excerpt">{{ $excerpt }}</p>

            <div class="forum-feed-meta">
              <div class="forum-author">
                <span class="forum-avatar">{{ strtoupper(substr($authorName, 0, 1)) }}</span>
                <span class="forum-author-name">{{ $authorName }}</span>
                @if ($isAuthorAdmin)
                  <span class="forum-role-badge">Admin</span>
                @endif
              </div>
              <span class="forum-meta-dot" aria-hidden="true">&middot;</span>
              <span class="forum-time"><i class="fa-regular fa-clock"></i> {{ optional($t->created_at)->diffForHumans() ?? 'Baru saja' }}</span>
              <span class="forum-replies-pill ms-auto">
                <i class="fa-regular fa-comment-dots"></i>
                {{ (int) ($t->reply_count ?? 0) }} balasan
              </span>
            </div>
          </a>
        </article>
      @empty
        <div class="forum-empty-card">
          <div class="forum-empty-icon"><i class="fa-regular fa-comments"></i></div>
          <h3>Belum ada diskusi ditemukan</h3>
          <p>
            @if ($search !== '' || $activeCategory > 0)
              Tidak ada thread yang cocok dengan filter atau pencarian saat ini.
            @else
              Jadilah yang pertama membuka obrolan seru bersama komunitas Otaku Track!
            @endif
          </p>
          <div class="d-flex justify-content-center gap-2 flex-wrap">
            @if ($search !== '' || $activeCategory > 0)
              <a class="btn btn-outline-light" href="{{ route('forum') }}">Reset Filter</a>
            @endif
            @if (auth()->check())
              <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#threadModal">
                <i class="fa-solid fa-plus"></i> Buat Thread Pertama
              </button>
            @else
              <a class="btn btn-primary" href="{{ route('login') }}">Login untuk Membuat Thread</a>
            @endif
          </div>
        </div>
      @endforelse
    </section>

  </div>
</div>

@if (auth()->check())
<div class="modal fade" id="threadModal" tabindex="-1" aria-labelledby="threadModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content app-modal">
      <div class="modal-header">
        <div>
          <div class="card-eyebrow mb-1">BUKA TOPIK BARU</div>
          <h5 class="modal-title mb-0" id="threadModalLabel">Buat Thread Diskusi</h5>
        </div>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <form method="post" action="{{ route('forum.thread.create') }}">
        @csrf
        <div class="modal-body">
          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label class="form-label" for="threadCategorySelect">Kategori</label>
              <select id="threadCategorySelect" name="category_id" class="form-select">
                @foreach ($categories as $c)
                  <option value="{{ (int) $c->id }}" {{ ($activeCategory === (int) $c->id || ($prefill['media_type'] && strtolower($c->name) === $prefill['media_type'])) ? 'selected' : '' }}>{{ $c->name }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label" for="threadMediaTypeSelect">Tipe Topik (Opsional)</label>
              <select id="threadMediaTypeSelect" name="media_type" class="form-select">
                <option value="">Diskusi Umum</option>
                <option value="anime" {{ ($prefill['media_type'] ?? '') === 'anime' ? 'selected' : '' }}>Terkait Anime</option>
                <option value="manga" {{ ($prefill['media_type'] ?? '') === 'manga' ? 'selected' : '' }}>Terkait Manga</option>
              </select>
              <input type="hidden" name="external_id" value="{{ (string) ($prefill['external_id'] ?? '') }}">
            </div>
          </div>

          @if (! empty($prefill['external_id']))
            <div class="alert alert-info py-2 px-3 small mb-3" style="background:rgba(63,131,248,.12);border-color:rgba(96,165,250,.3);color:#bfdbfe">
              <i class="fa-solid fa-link me-1"></i> Thread ini akan otomatis terhubung ke {{ strtoupper($prefill['media_type']) }} #{{ $prefill['external_id'] }}.
            </div>
          @endif

          <div class="mb-3">
            <label class="form-label" for="threadTitleInput">Judul Diskusi</label>
            <input id="threadTitleInput" name="title" class="form-control" maxlength="180" placeholder="Contoh: Rekomendasi anime fantasy mirip Frieren?" value="{{ (string) ($prefill['title'] ?? '') }}" required>
          </div>

          <div>
            <label class="form-label" for="threadBodyInput">Isi Diskusi</label>
            <textarea id="threadBodyInput" name="body" class="form-control" rows="6" placeholder="Tulis pertanyaan, teori, atau ulasan kamu di sini..." required></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-light" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary"><i class="fa-solid fa-paper-plane"></i> Publikasikan Thread</button>
        </div>
      </form>
    </div>
  </div>
</div>

@if (! empty($openNewModal))
  @push('scripts')
  <script>
    document.addEventListener('DOMContentLoaded', () => {
      const el = document.getElementById('threadModal');
      if (el && window.bootstrap?.Modal) {
        window.bootstrap.Modal.getOrCreateInstance(el).show();
      }
    });
  </script>
  @endpush
@endif
@endif
@endsection
