@extends('layouts.app')

@php
    $authorName = $thread->user->username ?? 'User';
    $isOpAdmin = ($thread->user->role ?? '') === 'admin';
    $mediaDetailUrl = ($thread->external_id && $thread->media_type)
        ? App\Support\OtakuHelper::mediaDetailUrl($thread->media_type, (int) $thread->external_id)
        : null;
@endphp

@section('content')
<div class="forum-page py-4 py-md-5">
  <div class="container" style="max-width: 920px">

    <!-- Top Breadcrumb & Linked Media -->
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
      <a class="forum-back-link" href="{{ route('forum') }}">
        <i class="fa-solid fa-arrow-left"></i>
        <span>Kembali ke Forum</span>
      </a>

      @if ($mediaDetailUrl)
        <a class="forum-media-link-btn" href="{{ $mediaDetailUrl }}">
          <i class="fa-solid {{ $thread->media_type === 'manga' ? 'fa-book-open' : 'fa-film' }}"></i>
          <span>Lihat Detail {{ ucfirst($thread->media_type) }} #{{ (int) $thread->external_id }}</span>
          <i class="fa-solid fa-arrow-up-right-from-square"></i>
        </a>
      @endif
    </div>

    <!-- Main Thread Card -->
    <article class="thread-hero-card mb-4">
      <div class="thread-card-top">
        <div class="forum-author">
          <span class="forum-avatar forum-avatar-lg">{{ strtoupper(substr($authorName, 0, 1)) }}</span>
          <div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
              <strong class="text-white">{{ $authorName }}</strong>
              <span class="forum-op-badge">OP</span>
              @if ($isOpAdmin)
                <span class="forum-role-badge">Admin</span>
              @endif
            </div>
            <div class="forum-time">
              <span>{{ optional($thread->created_at)->diffForHumans() ?? '' }}</span>
              @if ($thread->created_at)
                <span aria-hidden="true">&middot;</span>
                <span>{{ $thread->created_at->format('d M Y, H:i') }}</span>
              @endif
            </div>
          </div>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
          <span class="forum-cat-badge cat-blue">{{ $thread->category->name ?? 'General' }}</span>
          @if ($thread->is_locked)
            <span class="forum-lock-badge"><i class="fa-solid fa-lock"></i> Terkunci</span>
          @endif
        </div>
      </div>

      <h1 class="thread-main-title">{{ $thread->title }}</h1>

      <div class="thread-body">{!! nl2br(e($thread->body)) !!}</div>

      <div class="thread-action-bar">
        @if (auth()->check())
          <form method="post" action="{{ route('forum.vote') }}" class="m-0">
            @csrf
            <input type="hidden" name="thread_id" value="{{ (int) $thread->id }}">
            <button type="submit" class="thread-vote-btn {{ $myVote ? 'is-voted' : '' }}">
              <i class="fa-solid fa-caret-up"></i>
              <span>{{ $myVote ? 'Upvoted' : 'Upvote' }}</span>
              <strong>{{ (int) $voteCount }}</strong>
            </button>
          </form>
        @else
          <a href="{{ route('login') }}" class="thread-vote-btn">
            <i class="fa-solid fa-caret-up"></i>
            <span>Upvote</span>
            <strong>{{ (int) $voteCount }}</strong>
          </a>
        @endif

        <span class="forum-stat-pill">
          <i class="fa-regular fa-comment-dots"></i>
          <strong>{{ $replies->count() }}</strong> Balasan
        </span>

        <button type="button" class="thread-share-btn ms-auto" onclick="navigator.clipboard?.writeText(window.location.href).then(() => { const s = this.querySelector('span'); if (s) { s.textContent = 'Link Tersalin!'; setTimeout(() => s.textContent = 'Salin Link', 1800); } });">
          <i class="fa-solid fa-share-nodes"></i>
          <span>Salin Link</span>
        </button>
      </div>
    </article>

    <!-- Replies Section -->
    <section class="mb-4" aria-label="Balasan thread">
      <div class="d-flex align-items-center justify-content-between mb-3">
        <h2 class="h5 fw-bold mb-0 text-white">
          <i class="fa-regular fa-comments me-2 text-primary"></i>Balasan Komunitas ({{ $replies->count() }})
        </h2>
      </div>

      @forelse ($replies as $index => $r)
        @php
            $replyUser = $r->user->username ?? 'User';
            $isReplyOp = (int) $r->user_id === (int) $thread->user_id;
            $isReplyAdmin = ($r->user->role ?? '') === 'admin';
        @endphp
        <div class="reply-card mb-3">
          <div class="reply-card-head">
            <div class="forum-author">
              <span class="forum-avatar">{{ strtoupper(substr($replyUser, 0, 1)) }}</span>
              <div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                  <strong class="text-white small">{{ $replyUser }}</strong>
                  @if ($isReplyOp)
                    <span class="forum-op-badge">OP</span>
                  @endif
                  @if ($isReplyAdmin)
                    <span class="forum-role-badge">Admin</span>
                  @endif
                </div>
                <div class="forum-time">{{ optional($r->created_at)->diffForHumans() ?? '' }}</div>
              </div>
            </div>
            <span class="reply-number">#{{ $index + 1 }}</span>
          </div>
          <div class="reply-body">{!! nl2br(e($r->body)) !!}</div>
        </div>
      @empty
        <div class="forum-empty-card py-4 mb-3">
          <p class="mb-0">Belum ada balasan di thread ini. Mulai komentar pertamamu di bawah!</p>
        </div>
      @endforelse
    </section>

    <!-- Reply Composer / Locked / Guest CTA -->
    @if ($thread->is_locked)
      <div class="content-card text-center py-4">
        <div class="mb-2 text-warning"><i class="fa-solid fa-lock fa-lg"></i></div>
        <h5 class="mb-1 text-white">Thread Ini Dikunci</h5>
        <p class="text-secondary small mb-0">Moderator telah mengunci diskusi ini sehingga balasan baru tidak dapat ditambahkan.</p>
      </div>
    @elseif (auth()->check())
      <div class="content-card">
        <div class="card-eyebrow">GABUNG DISKUSI</div>
        <h5 class="mb-3 text-white">Tulis Balasan</h5>
        <form method="post" action="{{ route('forum.reply') }}">
          @csrf
          <input type="hidden" name="thread_id" value="{{ (int) $thread->id }}">
          <textarea name="body" class="form-control mb-3 forum-reply-textarea" rows="4" placeholder="Bagikan pendapat, teori, atau tanggapan kamu..." required></textarea>
          <div class="d-flex justify-content-end">
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-paper-plane"></i> Kirim Balasan</button>
          </div>
        </form>
      </div>
    @else
      <div class="content-card d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
          <h5 class="mb-1 text-white">Ingin membalas diskusi ini?</h5>
          <p class="text-secondary small mb-0">Login atau daftar gratis untuk ikut berkomentar dan memberi upvote.</p>
        </div>
        <div class="d-flex gap-2">
          <a class="btn btn-outline-light" href="{{ route('register') }}">Daftar</a>
          <a class="btn btn-primary" href="{{ route('login') }}">Login</a>
        </div>
      </div>
    @endif

  </div>
</div>
@endsection
