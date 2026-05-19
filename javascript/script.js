// Hamburguer toggle

document.querySelectorAll('button[data-hamburguer]').forEach(btn => {
    btn.addEventListener('click', () => {
        const target = btn.nextElementSibling;
        if (!target) return;
        target.classList.toggle('open');
        btn.classList.toggle('open');
    });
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

// Avatar file-input preview

function setupAvatarPreview(input, label, onLoad) {
    input.addEventListener('change', function () {
        const file = this.files[0];
        if (!file) return;
        if (!file.type.startsWith('image/')) {
            alert('Please select an image file.');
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
        const errorEl = this.querySelector('.error');
        fetch(this.action, { method: 'POST', body: new FormData(this) })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    window.location.href = 'classes.php';
                } else {
                    const messages = {
                        invalid_credentials: 'Invalid username or password.',
                    };
                    errorEl.textContent = messages[data.error] ?? 'Something went wrong. Please try again.';
                    errorEl.style.display = '';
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
        const errorEl = this.querySelector('.error');
        fetch(this.action, { method: 'POST', body: new FormData(this) })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    window.location.href = 'classes.php';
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
                    errorEl.textContent = messages[data.error] ?? 'Something went wrong. Please try again.';
                    errorEl.style.display = '';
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
    let originalSrc = profileImg.src;
    let pendingAvatarSrc = null;

    if (profileEdit.style.display !== 'none') {
        profileEdit.style.display = 'block';
        profileEdit.closest('.profile').classList.add('editing');
        editToggle.textContent = 'Cancel';
    }

    editToggle.addEventListener('click', function () {
        const isEditing = profileEdit.style.display !== 'block';
        if (isEditing) {
            profileEdit.style.display = 'block';
            profileEdit.closest('.profile').classList.add('editing');
            editToggle.textContent = 'Cancel';
        } else {
            profileImg.src = originalSrc;
            avatarLabel.style.backgroundImage = '';
            avatarLabel.querySelector('.placeholder').style.display = '';
            profilePic.value = '';
            pendingAvatarSrc = null;
            profileEdit.style.display = 'none';
            profileEdit.closest('.profile').classList.remove('editing');
            editToggle.textContent = 'Edit Profile';
        }
    });

    if (profilePic) {
        setupAvatarPreview(profilePic, avatarLabel, src => { pendingAvatarSrc = src; });
    }

    const profileForm = profileEdit.querySelector('form');
    const profileErrorEl = profileEdit.querySelector('.error');

    profileForm.addEventListener('submit', function (e) {
        e.preventDefault();
        fetch(this.action, { method: 'POST', body: new FormData(this) })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    if (document.querySelector('#isTrainer')) {
                        location.reload();
                        return;
                    }
                    document.querySelector('[data-profile-field="name"]').textContent = data.name;
                    document.querySelector('[data-profile-field="username"]').textContent = data.username;
                    document.querySelector('[data-profile-field="email"]').textContent = data.email;
                    document.querySelector('[data-profile-field="phone"]').textContent = data.phone;
                    if (pendingAvatarSrc) {
                        profileImg.src = pendingAvatarSrc;
                        originalSrc = pendingAvatarSrc;
                        const userCard = document.querySelector('.user-card');
                        const savedUserId = profileForm.querySelector('input[name="user_id"]').value;
                        if (userCard && userCard.dataset.userId === savedUserId) {
                            userCard.querySelector('img').src = pendingAvatarSrc;
                        }
                        pendingAvatarSrc = null;
                    }
                    profilePic.value = '';
                    avatarLabel.style.backgroundImage = '';
                    avatarLabel.querySelector('.placeholder').style.display = '';
                    profileErrorEl.style.display = 'none';

                    const bioEl = document.querySelector('[data-profile-field="bio"]');
                    if (bioEl) bioEl.textContent = data.bio;

                    const specEl = document.querySelector('[data-profile-field="specializations"]');
                    if (specEl) {
                        specEl.innerHTML = '';
                        (data.specializations ?? []).forEach(s => {
                            const p = document.createElement('p');
                            p.className = 'badge intermediate';
                            p.textContent = s[0].toUpperCase() + s.slice(1);
                            specEl.appendChild(p);
                        });
                    }

                    profileEdit.style.display = 'none';
                    profileEdit.closest('.profile').classList.remove('editing');
                    editToggle.textContent = 'Edit Profile';
                } else {
                    if (data.error === 'unauthorized') {
                        window.location.href = '.php';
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
                    profileErrorEl.textContent = messages[data.error] ?? 'Something went wrong. Please try again.';
                    profileErrorEl.style.display = '';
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
        const errorEl = this.querySelector('.create-error');

        const scheduleEntries = Array.from(document.querySelectorAll('#schedule-list .schedule-entry'));
        const seen = new Set();
        for (const entry of scheduleEntries) {
            const weekday = entry.querySelector('select').value;
            const time = entry.querySelector('input[type="time"]').value;
            
            const key = `${weekday}|${time}`;
            if (seen.has(key)) {
                errorEl.textContent = 'Two schedule slots cannot have the same day and time.';
                errorEl.style.display = '';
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
                    errorEl.textContent = messages[data.error] ?? 'Something went wrong. Please try again.';
                    errorEl.style.display = '';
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

// Delete profile (admin only)

const deleteToggle = document.querySelector('#delete-toggle');
if (deleteToggle) {
    const deleteModal = document.querySelector('#delete-popUp');
    const deleteCancel = document.querySelector('#delete-cancel');
    const deleteConfirm = document.querySelector('#delete-confirm');
    const deleteForm = document.querySelector('#delete-form');

    deleteToggle.addEventListener('click', e => {
        e.preventDefault();
        deleteModal.classList.add('open');
    });

    deleteCancel.addEventListener('click', () => deleteModal.classList.remove('open'));

    deleteModal.addEventListener('click', e => {
        if (e.target === deleteModal) deleteModal.classList.remove('open');
    });

    deleteConfirm.addEventListener('click', () => deleteForm.submit());
}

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
                        const warning = document.createElement('p');
                        warning.className = 'enroll-warning';
                        warning.textContent = data.error;
                        document.body.appendChild(warning);
                        setTimeout(() => warning.remove(), 3500);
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
            .catch(() => { window.location.href = 'classes.php'; });
    });
});
