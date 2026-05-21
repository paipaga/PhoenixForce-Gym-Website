// Hamburguer toggle

document.addEventListener('click', e => {
    const btn = e.target.closest('[data-hamburguer]');
    if (btn) {
        const target = btn.nextElementSibling;
        if (!target) return;
        target.classList.toggle('open');
        btn.classList.toggle('open');
    }
});

// Main page

const zoneContainer = document.querySelector('.training-zones .card-grid');
const prevBtn = document.querySelector('.slider-btn.prev');
const nextBtn = document.querySelector('.slider-btn.next');

if (zoneContainer && prevBtn && nextBtn) {
    const updateScroll = () => {
        const card = zoneContainer.querySelector('.class-card');
        const gap = parseFloat(getComputedStyle(zoneContainer).gap) || 24;
        return (card ? card.offsetWidth : 0) + gap;
    };
    nextBtn.addEventListener('click', () => zoneContainer.scrollBy({ left: updateScroll(), behavior: 'smooth' }));
    prevBtn.addEventListener('click', () => zoneContainer.scrollBy({ left: -updateScroll(), behavior: 'smooth' }));
}

const slides = document.querySelectorAll('.gym-room ul li');
if (slides.length) {
    let currentSlide = 0;
    slides[0].classList.add('active');
    setInterval(() => {
        slides[currentSlide].classList.remove('active');
        currentSlide = (currentSlide + 1) % slides.length;
        slides[currentSlide].classList.add('active');
    }, 5000);
}

// Error Warning

let warningTimer = null;
function showWarning(message) {
    const existing = document.querySelector('.warning');
    if (existing) existing.remove();
    clearTimeout(warningTimer);

    const warning = document.createElement('p');
    warning.className = 'warning';
    warning.textContent = message;
    document.body.appendChild(warning);
    warningTimer = setTimeout(() => warning.remove(), 5000);
}

// Avatar file-input preview

function setupAvatarPreview(input, label, onLoad) {
    input.addEventListener('change', function () {
        const file = this.files[0];
        if (!file) return;
        if (!file.type.startsWith('image/')) {
            showWarning('Please select an image file.');
            this.value = '';
            return;
        }
        const reader = new FileReader();
        reader.onload = e => {
            const src = e.target.result;
            label.style.backgroundImage = `url(${src})`;
            label.style.backgroundSize = 'cover';
            label.style.backgroundPosition = 'center';
            label.querySelectorAll('.placeholder, .hint').forEach(el => el.style.display = 'none');
            if (onLoad) onLoad(src);
        };
        reader.readAsDataURL(file);
    });
}

// Login page

const loginForm = document.querySelector('form.login');
if (loginForm) {
    loginForm.addEventListener('submit', function (e) {
        e.preventDefault();
        fetch(this.action, { method: 'POST', body: new FormData(this) })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    window.location.href = data.redirect ?? 'main.php';
                } else {
                    const messages = {
                        invalid_credentials: 'Invalid username or password.',
                    };
                    showWarning(messages[data.error] ?? 'Something went wrong. Please try again.');
                }
            });
    });
}

// Register page

const registerPic = document.querySelector('#profilepic');
if (registerPic && !document.querySelector('#edit-toggle')) {
    setupAvatarPreview(registerPic, document.querySelector('form .avatar label'));
}

const registerForm = document.querySelector('form.register');
if (registerForm) {
    registerForm.addEventListener('submit', function (e) {
        e.preventDefault();
        fetch(this.action, { method: 'POST', body: new FormData(this) })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    window.location.href = data.redirect ?? 'main.php';
                } else {
                    const messages = {
                        invalid_username: 'Username can only contain lowercase letters, numbers, and underscores.',
                        invalid_password: 'Password cannot contain spaces.',
                        invalid_name: 'Name can only contain letters, spaces, hyphens, and apostrophes.',
                        invalid_email: 'Please enter a valid email address.',
                        invalid_birthday: 'Please enter a valid date of birth.',
                        invalid_phone: 'Please enter a valid phone number.',
                        username_taken: 'That username is already taken.',
                        email_taken: 'That email is already in use by another account.',
                    };
                    showWarning(messages[data.error] ?? 'Something went wrong. Please try again.');
                }
            });
    });
}

// Profile page

const editToggle = document.querySelector('#edit-toggle');
if (editToggle) {
    const profileInfo = document.querySelector('.profile .info-box');
    const profileEdit = document.querySelector('.profile .edit');
    const profileImg = profileInfo.querySelector('img');
    const avatarLabel = profileEdit.querySelector('.avatar label');
    const profilePic = document.querySelector('#profilepic');
    const editToggleLabel = editToggle.querySelector('span');
    let originalSrc = profileImg.src;

    if (profileEdit.style.display !== 'none') {
        profileEdit.style.display = 'block';
        profileEdit.closest('.profile').classList.add('editing');
        editToggleLabel.textContent = 'Cancel';
    }

    editToggle.addEventListener('click', function () {
        const isEditing = profileEdit.style.display !== 'block';
        if (isEditing) {
            profileEdit.style.display = 'block';
            profileEdit.closest('.profile').classList.add('editing');
            editToggleLabel.textContent = 'Cancel';
        } else {
            profileImg.src = originalSrc;
            avatarLabel.style.backgroundImage = '';
            avatarLabel.querySelector('.placeholder').style.display = '';
            profilePic.value = '';
            profileEdit.style.display = 'none';
            profileEdit.closest('.profile').classList.remove('editing');
            editToggleLabel.textContent = 'Edit Profile';
        }
    });

    if (profilePic) {
        setupAvatarPreview(profilePic, avatarLabel);
    }

    const profileForm = profileEdit.querySelector('form');

    profileForm.addEventListener('submit', function (e) {
        e.preventDefault();
        fetch(this.action, { method: 'POST', body: new FormData(this) })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    if (data.error === 'unauthorized') {
                        window.location.href = 'main.php';
                        return;
                    }
                    const messages = {
                        invalid_username: 'Username can only contain lowercase letters, numbers, and underscores.',
                        invalid_password: 'Password cannot contain spaces.',
                        invalid_name: 'Name can only contain letters, spaces, hyphens, and apostrophes.',
                        invalid_email: 'Please enter a valid email address.',
                        invalid_birthday: 'Please enter a valid date of birth.',
                        invalid_phone: 'Please enter a valid phone number.',
                        username_taken: 'That username is already taken.',
                        email_taken: 'That email is already in use by another account.',
                    };
                    showWarning(messages[data.error] ?? 'Something went wrong. Please try again.');
                }
            });
    });
}

const isTrainerCheckbox = document.querySelector('#isTrainer');
if (isTrainerCheckbox) {
    const trainerFields = document.querySelector('#trainer-fields');
    isTrainerCheckbox.addEventListener('change', () => {
        trainerFields.style.display = isTrainerCheckbox.checked ? '' : 'none';
    });
}

// Create class page Mister AI

const classPic = document.querySelector('#classpic');
if (classPic) {
    const thumbLabel = document.querySelector('.create-thumb-label');
    classPic.addEventListener('change', function () {
        const file = this.files[0];
        if (!file || !file.type.startsWith('image/')) return;
        const reader = new FileReader();
        reader.onload = e => {
            thumbLabel.style.backgroundImage = `url(${e.target.result})`;
            thumbLabel.style.backgroundSize = 'cover';
            thumbLabel.style.backgroundPosition = 'center';
            thumbLabel.querySelector('.placeholder').style.display = 'none';
        };
        reader.readAsDataURL(file);
    });
}

const addScheduleBtn = document.querySelector('#add-schedule');
if (addScheduleBtn) {
    const scheduleList = document.querySelector('#schedule-list');

    const weekdayOptions = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday']
        .map(d => `<option value="${d}">${d[0].toUpperCase() + d.slice(1)}</option>`).join('');

    function reindex() {
        Array.from(scheduleList.children).forEach((entry, i) => {
            entry.querySelector('select').name = `schedules[${i}][weekday]`;
            entry.querySelector('input[type="time"]').name = `schedules[${i}][start_time]`;
        });
        const removeButtons = scheduleList.querySelectorAll('.remove-schedule');
        removeButtons.forEach(btn => btn.disabled = scheduleList.children.length === 1);
    }

    addScheduleBtn.addEventListener('click', () => {
        const entry = document.createElement('div');
        entry.className = 'schedule-entry';
        entry.innerHTML = `
            <select required>${weekdayOptions}</select>
            <input type="time" value="09:00" required>
            <button type="button" class="btn secondary remove-schedule">✕</button>
        `;
        scheduleList.appendChild(entry);
        reindex();
    });

    scheduleList.addEventListener('click', e => {
        if (e.target.classList.contains('remove-schedule')) {
            e.target.closest('.schedule-entry').remove();
            reindex();
        }
    });
}

const createClassForm = document.querySelector('.create-class-form');
if (createClassForm) {
    createClassForm.addEventListener('submit', function (e) {
        e.preventDefault();

        const scheduleEntries = Array.from(document.querySelectorAll('#schedule-list .schedule-entry'));
        const seen = new Set();
        for (const entry of scheduleEntries) {
            const weekday = entry.querySelector('select').value;
            const time = entry.querySelector('input[type="time"]').value;

            const key = `${weekday}|${time}`;
            if (seen.has(key)) {
                showWarning('Two schedule slots cannot have the same day and time.');
                return;
            }
            seen.add(key);
        }

        fetch(this.action, { method: 'POST', body: new FormData(this) })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    window.location.href = 'class.php?class_id=' + data.class_id;
                } else {
                    const messages = {
                        name_taken: 'A class with that name already exists.',
                        invalid: 'Please fill in all required fields correctly.',
                        unauthorized: 'You do not have permission to do this.',
                    };
                    showWarning(messages[data.error] ?? 'Something went wrong. Please try again.');
                }
            });
    });
}

// Password visibility toggle

document.querySelectorAll('.toggle-password').forEach(btn => {
    btn.addEventListener('click', () => {
        const input = btn.closest('.password-wrapper').querySelector('input');
        const isHidden = input.type === 'password';
        input.type = isHidden ? 'text' : 'password';

        btn.querySelector('.eye-icon').style.display = isHidden ? 'none' : '';
        btn.querySelector('.eye-off-icon').style.display = isHidden ? '' : 'none';
        btn.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
    });
});

// PopUp handling

const popUp = document.querySelector('.delete.popUp');
const popUpToggle = document.querySelector('#delete-toggle') ?? document.querySelector('.popUp-toggle');

if (popUp && popUpToggle) {
    const cancel = popUp.querySelector('#cancel');
    const confirm = popUp.querySelector('#confirm');
    const deleteForm = document.querySelector('#delete-form');

    const openPopUp = () => popUp.classList.add('open');
    const closePopUp = () => popUp.classList.remove('open');

    popUpToggle.addEventListener('click', openPopUp);
    if (cancel) cancel.addEventListener('click', closePopUp);
    popUp.addEventListener('click', e => { if (e.target === popUp) closePopUp(); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape') closePopUp(); });

    if (confirm && deleteForm) confirm.addEventListener('click', () => deleteForm.submit());
}

// Equipment page

document.querySelectorAll('.eq-edit-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        const card = btn.closest('.class-card');
        const kebab = btn.closest('.kebab');
        kebab.querySelector('.toggle').classList.remove('open');
        kebab.querySelector('.menu').classList.remove('open');
        card.classList.add('editing');
    });
});

document.querySelectorAll('.eq-delete-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        const card = btn.closest('.class-card');
        const kebab = btn.closest('.kebab');
        kebab.querySelector('.toggle').classList.remove('open');
        kebab.querySelector('.menu').classList.remove('open');
        document.querySelector('#eq-delete-id').value = card.dataset.id;
        document.querySelector('.popUp-toggle').click();
    });
});

document.querySelectorAll('.eq-cancel-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        btn.closest('.class-card').classList.remove('editing');
    });
});

document.querySelectorAll('.eq-edit').forEach(form => {
    const fileInput = form.querySelector('[name="equipic"]');
    const thumbLabel = form.querySelector('.create-thumb-label');
    let previewDataUrl = null;

    if (fileInput && thumbLabel) {
        fileInput.addEventListener('change', function () {
            const file = this.files[0];
            if (!file || !file.type.startsWith('image/')) return;
            const reader = new FileReader();
            reader.onload = e => {
                previewDataUrl = e.target.result;
                thumbLabel.style.backgroundImage = `url(${previewDataUrl})`;
                thumbLabel.classList.add('has-preview');
            };
            reader.readAsDataURL(file);
        });
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        fetch(this.action, { method: 'POST', body: new FormData(this) })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    const card = form.closest('.class-card');
                    const view = card.querySelector('.eq-view');
                    const qty = parseInt(form.querySelector('[name="quantity"]').value);
                    view.querySelector('.title').textContent = form.querySelector('[name="name"]').value;
                    view.querySelector('.description').textContent = form.querySelector('[name="description"]').value;
                    view.querySelector('.eq-qty').textContent = qty + ' available';
                    card.classList.toggle('out-of-stock', qty === 0);
                    if (previewDataUrl) {
                        const thumb = card.querySelector('.thumbnail');
                        let img = thumb.querySelector('img');
                        if (!img) {
                            thumb.innerHTML = '';
                            img = document.createElement('img');
                            thumb.appendChild(img);
                        }
                        img.src = previewDataUrl;
                        previewDataUrl = null;
                    }
                    card.classList.remove('editing');
                } else {
                    showWarning(data.error === 'unauthorized' ? 'You do not have permission to do this.' : 'Failed to save changes.');
                }
            });
    });
});

// Class page

document.querySelectorAll('.enroll-form').forEach(function (form) {
    form.addEventListener('submit', function (e) {
        e.preventDefault();
        const action = this.dataset.action;
        const button = this.querySelector('button');
        const capacity = parseInt(this.dataset.capacity, 10);
        const currentForm = this;

        fetch(this.action, { method: 'POST', body: new FormData(currentForm) })
            .then(res => { if (res.ok) return res.json(); })
            .then(data => {
                if (!data) return;
                if (!data.success) {
                    if (data.error === 'Not logged in') {
                        window.location.href = 'login.php';
                    } else {
                        showWarning(data.error);
                    }
                    return;
                }

                const badge = currentForm.closest('.lesson').querySelector('.badge');
                const spots = data.available_spots;

                if (action === 'enroll') {
                    button.textContent = 'Unenroll';
                    currentForm.action = currentForm.action.replace('action_enroll', 'action_unenroll');
                    currentForm.dataset.action = 'disenroll';
                    if (spots == 0) {
                        badge.className = 'badge advanced';
                        badge.textContent = 'Full';
                    } else if (spots < capacity / 2) {
                        badge.className = 'badge intermediate';
                        badge.textContent = spots + ' spots';
                    } else {
                        badge.className = 'badge beginner';
                        badge.textContent = spots + ' spots';
                    }
                } else {
                    button.textContent = 'Enroll';
                    currentForm.action = currentForm.action.replace('action_unenroll', 'action_enroll');
                    currentForm.dataset.action = 'enroll';
                    if (spots < capacity / 2) {
                        badge.className = 'badge intermediate';
                        badge.textContent = spots + ' spots';
                    } else {
                        badge.className = 'badge beginner';
                        badge.textContent = spots + ' spots';
                    }
                }
            })
            .catch(() => { window.location.href = 'main.php'; });
    });
});
