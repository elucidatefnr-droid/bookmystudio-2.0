document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-studio-image-upload]').forEach((uploadArea) => {
        const form = uploadArea.closest('form');
        const inputs = Array.from(uploadArea.querySelectorAll('[data-studio-image-input]'));
        const countLabel = uploadArea.querySelector('[data-image-count]');
        const feedback = uploadArea.querySelector('[data-image-feedback]');
        const maxImages = Number(uploadArea.dataset.maxImages || 5);
        const maxFileSize = Number(uploadArea.dataset.maxFileSize || 3145728);
        const existingImageChecks = Array.from(uploadArea.parentElement.querySelectorAll('[data-existing-image]'));
        const selectAllExistingImages = uploadArea.parentElement.querySelector('[data-select-all-existing-images]');
        const existingImageSelectionCount = uploadArea.parentElement.querySelector('[data-existing-image-selection-count]');
        const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
        const previewUrls = new Map();
        let feedbackMessage = '';

        const selectedCount = () => inputs.filter((input) => input.files && input.files.length > 0).length;
        const keptExistingCount = () => existingImageChecks.filter((checkbox) => !checkbox.checked).length;
        const totalImageCount = () => selectedCount() + keptExistingCount();

        const updateCount = () => {
            const count = totalImageCount();
            countLabel.textContent = `${count} of ${maxImages} photos selected. Photos are optional.`;
            existingImageChecks.forEach((checkbox) => {
                const card = checkbox.closest('[data-existing-image-card]');
                if (card) card.style.opacity = checkbox.checked ? '0.45' : '1';
            });
            const removalCount = existingImageChecks.filter((checkbox) => checkbox.checked).length;
            if (existingImageSelectionCount) {
                existingImageSelectionCount.textContent = `${removalCount} selected for removal`;
            }
            if (selectAllExistingImages) {
                selectAllExistingImages.checked = existingImageChecks.length > 0 && removalCount === existingImageChecks.length;
                selectAllExistingImages.indeterminate = removalCount > 0 && removalCount < existingImageChecks.length;
            }
            feedback.textContent = feedbackMessage;
        };

        inputs.forEach((input) => {
            const slot = input.closest('.studio-image-slot');
            const preview = slot.querySelector('[data-image-preview]');
            const emptyPreview = slot.querySelector('[data-image-empty]');
            const fileName = slot.querySelector('[data-image-filename]');
            const removeButton = slot.querySelector('[data-image-remove]');

            const clearPreview = () => {
                if (previewUrls.has(input)) {
                    URL.revokeObjectURL(previewUrls.get(input));
                    previewUrls.delete(input);
                }
                preview.removeAttribute('src');
                preview.hidden = true;
                emptyPreview.hidden = false;
                removeButton.hidden = true;
                fileName.textContent = 'No image selected';
            };

            input.addEventListener('change', () => {
                const file = input.files && input.files[0];
                feedbackMessage = '';
                clearPreview();

                if (!file) {
                    updateCount();
                    return;
                }

                if (file.size > maxFileSize) {
                    input.value = '';
                    feedbackMessage = `${file.name} is too large. Choose an image ${Math.round(maxFileSize / 1024 / 1024)} MB or smaller.`;
                    updateCount();
                    return;
                }

                if (file.type && !allowedTypes.includes(file.type)) {
                    input.value = '';
                    feedbackMessage = 'Choose a JPG, PNG, or WEBP image.';
                    updateCount();
                    return;
                }

                if (totalImageCount() > maxImages) {
                    input.value = '';
                    feedbackMessage = `A studio can have no more than ${maxImages} images. Mark an existing photo for removal first.`;
                    clearPreview();
                    updateCount();
                    return;
                }

                const previewUrl = URL.createObjectURL(file);
                previewUrls.set(input, previewUrl);
                preview.src = previewUrl;
                preview.hidden = false;
                emptyPreview.hidden = true;
                removeButton.hidden = false;
                fileName.textContent = file.name;
                updateCount();
            });

            removeButton.addEventListener('click', () => {
                input.value = '';
                feedbackMessage = '';
                clearPreview();
                updateCount();
            });
        });

        existingImageChecks.forEach((checkbox) => checkbox.addEventListener('change', () => {
            if (checkbox.checked) {
                const card = checkbox.closest('[data-existing-image-card]');
                const coverChoice = card && card.querySelector('input[name="primary_image_id"]');
                if (coverChoice) coverChoice.checked = false;
            }
            feedbackMessage = '';
            updateCount();
        }));

        selectAllExistingImages?.addEventListener('change', () => {
            existingImageChecks.forEach((checkbox) => {
                checkbox.checked = selectAllExistingImages.checked;
                if (checkbox.checked) {
                    const card = checkbox.closest('[data-existing-image-card]');
                    const coverChoice = card && card.querySelector('input[name="primary_image_id"]');
                    if (coverChoice) coverChoice.checked = false;
                }
            });
            feedbackMessage = '';
            updateCount();
        });

        if (form) {
            form.addEventListener('submit', (event) => {
                const total = totalImageCount();
                if (total <= maxImages) return;

                event.preventDefault();
                feedbackMessage = `A studio can have no more than ${maxImages} images.`;
                updateCount();
                uploadArea.scrollIntoView({ behavior: 'smooth', block: 'center' });
                const firstEmptyInput = inputs.find((input) => !input.files || input.files.length === 0);
                if (firstEmptyInput) firstEmptyInput.focus({ preventScroll: true });
            });
        }

        updateCount();
    });
});
