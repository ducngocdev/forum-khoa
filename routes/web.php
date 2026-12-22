<?php
use App\Http\Controllers\{AccountManagementController, AnswerController, BookmarkController, BookController, ChatController, CommentController, FriendshipController, HomeController, ModerationController, NotificationController, ProfileController, QuestionController, ReportController, StatsController, SubjectManagementController, UserController, VoteController, WithdrawnContentController};
use Illuminate\Support\Facades\{Route, Storage};

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/questions', [QuestionController::class, 'index'])->name('questions.index');
Route::get('/questions/search-suggestions', [QuestionController::class, 'searchSuggestions'])->name('questions.search-suggestions');
Route::get('/stats', [StatsController::class, 'index'])->name('stats');
Route::get('/books', [BookController::class, 'index'])->name('books.index');
Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');

Route::middleware(['auth', 'not_banned'])->group(function () {
    Route::get('/dashboard', fn () => redirect()->route('questions.index'))->name('dashboard');
    Route::get('/admin/users', [AccountManagementController::class, 'index'])->name('admin.users.index');
    Route::get('/admin/subjects', [SubjectManagementController::class, 'index'])->name('admin.subjects.index');
    Route::post('/admin/subjects', [SubjectManagementController::class, 'store'])->name('admin.subjects.store');
    Route::patch('/admin/subjects/{subject}', [SubjectManagementController::class, 'update'])->name('admin.subjects.update');
    Route::delete('/admin/subjects/{subject}', [SubjectManagementController::class, 'destroy'])->name('admin.subjects.destroy');
    Route::patch('/admin/users/{user}/role', [AccountManagementController::class, 'updateRole'])->name('admin.users.role');
    Route::patch('/admin/users/{user}/lock', [AccountManagementController::class, 'lock'])->name('admin.users.lock');
    Route::patch('/admin/users/{user}/unlock', [AccountManagementController::class, 'unlock'])->name('admin.users.unlock');
    Route::delete('/admin/users/{user}', [AccountManagementController::class, 'destroy'])->name('admin.users.destroy');
    Route::get('/questions/create', [QuestionController::class, 'create'])->name('questions.create');
    Route::get('/questions/similar', [QuestionController::class, 'similar'])->name('questions.similar');
    Route::post('/questions', [QuestionController::class, 'store'])->middleware('throttle:5,1,questions')->name('questions.store');
    Route::get('/questions/{question}/edit', [QuestionController::class, 'edit'])->name('questions.edit');
    Route::put('/questions/{question}', [QuestionController::class, 'update'])->name('questions.update');
    Route::post('/questions/{question}/pin', [QuestionController::class, 'togglePin'])->name('questions.pin');
    Route::delete('/questions/{question}', [QuestionController::class, 'destroy'])->name('questions.destroy');
    Route::post('/questions/{question}/bookmark', [BookmarkController::class, 'storeQuestion'])->name('bookmarks.questions.store');
    Route::delete('/questions/{question}/bookmark', [BookmarkController::class, 'destroyQuestion'])->name('bookmarks.questions.destroy');
    Route::post('/questions/{question}/answers', [AnswerController::class, 'store'])->middleware('throttle:10,1,answers')->name('answers.store');
    Route::put('/answers/{answer}', [AnswerController::class, 'update'])->name('answers.update');
    Route::delete('/answers/{answer}', [AnswerController::class, 'destroy'])->name('answers.destroy');
    Route::post('/answers/{answer}/bookmark', [BookmarkController::class, 'storeAnswer'])->name('bookmarks.answers.store');
    Route::delete('/answers/{answer}/bookmark', [BookmarkController::class, 'destroyAnswer'])->name('bookmarks.answers.destroy');
    Route::post('/answers/{answer}/accept', [AnswerController::class, 'accept'])->name('answers.accept');
    Route::post('/comments', [CommentController::class, 'store'])->middleware('throttle:20,1,comments')->name('comments.store');
    Route::delete('/comments/{comment}', [CommentController::class, 'destroy'])->name('comments.destroy');
    Route::post('/votes', [VoteController::class, 'store'])->middleware('throttle:40,60,votes')->name('votes.store');
    Route::post('/reports', [ReportController::class, 'store'])->middleware('throttle:15,1,reports')->name('reports.store');
    Route::get('/books/create', [BookController::class, 'create'])->name('books.create');
    Route::post('/books', [BookController::class, 'store'])->middleware('throttle:5,1,books')->name('books.store');
    Route::patch('/books/{book}', [BookController::class, 'update'])->name('books.update');
    Route::post('/books/{book}/withdraw', [BookController::class, 'withdraw'])->name('books.withdraw');
    Route::delete('/books/{book}', [BookController::class, 'destroy'])->name('books.destroy');
    Route::get('/moderation', [ModerationController::class, 'index'])->name('moderation');
    Route::get('/withdrawn/{type}/{id}', [WithdrawnContentController::class, 'show'])->whereNumber('id')->name('withdrawn.show');
    Route::post('/moderation/{report}/hide', [ModerationController::class, 'hide'])->name('moderation.hide');
    Route::post('/moderation/{report}/dismiss', [ModerationController::class, 'dismiss'])->name('moderation.dismiss');
    Route::post('/moderation/votes/{vote}/approve', [ModerationController::class, 'approveSuspiciousVote'])->name('moderation.votes.approve');
    Route::delete('/moderation/votes/{vote}', [ModerationController::class, 'removeSuspiciousVote'])->name('moderation.votes.destroy');
    Route::post('/moderation/restore/{type}/{id}', [ModerationController::class, 'restore'])->name('moderation.restore');
    Route::delete('/moderation/questions/{question}', [ModerationController::class, 'destroyHiddenQuestion'])->name('moderation.questions.destroy');
    Route::delete('/moderation/hidden/{type}/{id}', [ModerationController::class, 'destroyHidden'])->name('moderation.hidden.destroy');
    Route::delete('/moderation/hidden', [ModerationController::class, 'destroyAllHidden'])->name('moderation.hidden.destroyAll');
    Route::delete('/moderation/audit-logs/{auditLog}', [ModerationController::class, 'destroyAuditLog'])->name('moderation.auditLogs.destroy');
    Route::delete('/moderation/audit-logs', [ModerationController::class, 'destroyAllAuditLogs'])->name('moderation.auditLogs.destroyAll');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/unread', [NotificationController::class, 'unread'])->name('notifications.unread');
    Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllAsRead'])->name('notifications.mark-all-read');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');

    // Chat riêng (Direct Messages)
    Route::get('/chat/conversations', [ChatController::class, 'conversations'])->name('chat.conversations');
    Route::get('/chat/messages/{partner}', [ChatController::class, 'messages'])->name('chat.messages');
    Route::post('/chat/messages/{message}/report', [ReportController::class, 'storeDirectMessage'])
        ->middleware('throttle:15,1,chat-report')
        ->name('chat.messages.report');
    Route::post('/chat/messages/{partner}', [ChatController::class, 'send'])->middleware('throttle:30,1,chat-send')->name('chat.send');
    Route::delete('/chat/messages/{message}', [ChatController::class, 'destroy'])->middleware('throttle:30,1,chat-delete')->name('chat.destroy');
    Route::post('/chat/block/{user}', [ChatController::class, 'block'])->name('chat.block');
    Route::delete('/chat/block/{user}', [ChatController::class, 'unblock'])->name('chat.unblock');
    Route::get('/chat/unread-counts', [ChatController::class, 'unreadCounts'])->name('chat.unread-counts');
    Route::get('/chat/search-users', [ChatController::class, 'searchUsers'])->name('chat.search-users');

    // Chức năng Bạn bè (Friendships)
    Route::get('/friends', [FriendshipController::class, 'index'])->name('friends.index');
    Route::post('/friends/request/{user}', [FriendshipController::class, 'sendRequest'])
        ->middleware('throttle:20,60,friend-request')
        ->name('friends.request');
    Route::post('/friends/accept/{user}', [FriendshipController::class, 'acceptRequest'])->name('friends.accept');
    Route::post('/friends/decline/{user}', [FriendshipController::class, 'declineRequest'])->name('friends.decline');
    Route::delete('/friends/cancel/{user}', [FriendshipController::class, 'cancelRequest'])->name('friends.cancel');
    Route::delete('/friends/{user}', [FriendshipController::class, 'unfriend'])->name('friends.unfriend');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::get('/questions/{question}', [QuestionController::class, 'show'])->name('questions.show');
Route::get('/questions/{question}/comments-panel', [QuestionController::class, 'commentsPanel'])->name('questions.comments-panel');

// Fallback serving public storage uploads even when public/storage symlink is absent
Route::get('/storage/{path}', function (string $path) {
    $normalized = ltrim(str_replace('\\', '/', $path), '/');
    abort_if($normalized === '' || str_contains($normalized, '..'), 404);
    abort_unless(Storage::disk('public')->exists($normalized), 404);

    return response()->file(Storage::disk('public')->path($normalized));
})->where('path', '.*')->name('storage.fallback');

require __DIR__ . '/auth.php';
