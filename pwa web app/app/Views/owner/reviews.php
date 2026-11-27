<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1">Customer Reviews & Replies</h2>
            <p class="text-white-50 mb-0">Read feedback from clients and respond to customer reviews</p>
        </div>
    </div>

    <div class="glass-card p-4">
        <?php if (empty($reviews)): ?>
            <div class="text-center py-5 text-white-50">
                <i class="bi bi-star fs-1 mb-3"></i>
                <h5>No Reviews Received Yet</h5>
                <p>Customer reviews will appear here once clients complete their studio bookings.</p>
            </div>
        <?php else: ?>
            <div class="d-flex flex-column gap-3">
                <?php foreach ($reviews as $r): ?>
                    <div class="p-3 rounded-3 bg-dark border border-secondary">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <h6 class="fw-bold text-white mb-0"><?= htmlspecialchars($r['user_name']) ?> <span class="text-white-50 small">for <?= htmlspecialchars($r['studio_name']) ?></span></h6>
                                <span class="text-white-50 small"><?= date('d M Y, g:i A', strtotime($r['created_at'])) ?></span>
                            </div>
                            <div class="text-warning">
                                <?= str_repeat('&#9733;', max(0, min(5, (int)$r['rating']))) ?><?= str_repeat('&#9734;', max(0, 5 - min(5, (int)$r['rating']))) ?>
                            </div>
                        </div>

                        <p class="text-white-50 small mb-3"><?= htmlspecialchars($r['comment']) ?></p>

                        <?php if ($r['owner_reply']): ?>
                            <div class="p-3 rounded bg-secondary bg-opacity-25 border-start border-primary border-3 small">
                                <div class="fw-bold text-primary mb-1"><i class="bi bi-reply-fill me-1"></i> Your Reply:</div>
                                <div class="text-white-50"><?= htmlspecialchars($r['owner_reply']) ?></div>
                            </div>
                        <?php else: ?>
                            <button class="btn btn-sm btn-outline-custom text-primary border-primary" data-bs-toggle="collapse" data-bs-target="#replyForm_<?= $r['id'] ?>">
                                <i class="bi bi-reply me-1"></i> Post Reply
                            </button>
                            <div class="collapse mt-3" id="replyForm_<?= $r['id'] ?>">
                                <form action="<?= APP_URL ?>/reviews/reply" method="POST">
                                    <?= $csrfField ?>
                                    <input type="hidden" name="review_id" value="<?= $r['id'] ?>">
                                    <div class="mb-2">
                                        <textarea name="owner_reply" class="form-control form-control-dark" rows="2" placeholder="Write a professional thank you or response..." required></textarea>
                                    </div>
                                    <button type="submit" class="btn btn-primary-gradient btn-sm">Submit Reply</button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
