document.addEventListener('click', e => {
    const btn = e.target.closest('[data-hamburguer]');
    if (btn) {
        const target = btn.nextElementSibling;
        if (!target) return;
        target.classList.toggle('open');
        btn.classList.toggle('open');
    }
});

// Classes page filters

const classesFilterForm = document.getElementById('filter-body');
if (classesFilterForm) {
    classesFilterForm.addEventListener('change', function () {
        const params = new URLSearchParams(new FormData(this));
        history.replaceState(null, '', '?' + params.toString());

        const grid = document.getElementById('classes-grid');

        fetch('../api/classes_cards.php?' + params.toString())
            .then(r => {
                if (r.status === 401) { window.location.href = 'login.php'; return null; }
                if (!r.ok) throw new Error(r.status);
                return r.text();
            })
            .then(html => { if (html && grid) grid.outerHTML = html; })
            .catch(() => showWarning('Failed to load classes.'));
    });
}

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

function initProfile() {
    const editToggle = document.querySelector('#edit-toggle');
    if (!editToggle) return;

    const profileInfo      = document.querySelector('.profile .info-box');
    const profileEdit      = document.querySelector('.profile .edit');
    const profileImg       = profileInfo.querySelector('img');
    const avatarLabel      = profileEdit.querySelector('.avatar label');
    const profilePic       = document.querySelector('#profilepic');
    const editToggleLabel  = editToggle.querySelector('span');
    const profileContainer = profileEdit.closest('.profile');
    let originalSrc = profileImg.src;

    editToggle.addEventListener('click', function () {
        const isEditing = profileContainer.classList.toggle('editing');
        if (isEditing) {
            editToggleLabel.textContent = 'Cancel';
        } else {
            profileImg.src = originalSrc;
            avatarLabel.style.backgroundImage = '';
            avatarLabel.querySelector('.placeholder').style.display = '';
            profilePic.value = '';
            editToggleLabel.textContent = 'Edit Profile';
        }
    });

    let avatarPreviewUrl = null;
    if (profilePic) {
        setupAvatarPreview(profilePic, avatarLabel, src => { avatarPreviewUrl = src; });
    }

    const isTrainerCheckbox = profileEdit.querySelector('#isTrainer');
    if (isTrainerCheckbox) {
        const trainerFields = profileEdit.querySelector('#trainer-fields');
        isTrainerCheckbox.addEventListener('change', () => {
            trainerFields.style.display = isTrainerCheckbox.checked ? '' : 'none';
        });
    }

    const profileForm = profileEdit.querySelector('form');
    const userId = profileForm.querySelector('[name="user_id"]').value;

    profileForm.addEventListener('submit', function (e) {
        e.preventDefault();
        fetch(this.action, { method: 'POST', body: new FormData(this) })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    fetch('../api/profile_main.php?user_id=' + encodeURIComponent(userId))
                        .then(r => {
                            if (r.status === 401) { window.location.href = 'login.php'; return null; }
                            if (!r.ok) throw new Error(r.status);
                            return r.text();
                        })
                        .then(html => {
                            if (!html) return;
                            if (avatarPreviewUrl) {
                                const headerAvatar = document.querySelector('.account-card img');
                                if (headerAvatar) headerAvatar.src = avatarPreviewUrl;
                            }
                            document.querySelector('main').outerHTML = html;
                            initProfile();
                        })
                        .catch(() => showWarning('Failed to reload profile.'));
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

initProfile();

// Create class page

const classPic = document.querySelector('#classpic');
if (classPic) {
    const thumbLabel = document.querySelector('.create-class .thumb label');
    setupAvatarPreview(classPic, thumbLabel);
}

const addScheduleBtn = document.querySelector('#add-schedule');
if (addScheduleBtn) {
    const scheduleList = document.querySelector('.create-class .schedule .list');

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
        entry.className = 'entry';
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
            e.target.closest('.entry').remove();
            reindex();
        }
    });
}

const createClassForm = document.querySelector('.create-class');
if (createClassForm) {
    createClassForm.addEventListener('submit', function (e) {
        e.preventDefault();

        const scheduleEntries = Array.from(document.querySelectorAll('.create-class .schedule .list .entry'));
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
                        invalid_name: 'Class name can only contain letters, numbers, spaces, and basic punctuation.',
                        invalid_summary: 'Please provide a summary.',
                        invalid_capacity: 'Capacity must be a positive number.',
                        invalid_duration: 'Duration must be a positive number.',
                        invalid_difficulty: 'Please select a valid difficulty level.',
                        unauthorized: 'You do not have permission to do this.',
                    };
                    showWarning(messages[data.error] ?? 'Something went wrong. Please try again.');
                }
            });
    });
}

// Password visibility toggle

document.addEventListener('click', e => {
    const btn = e.target.closest('.toggle-password');
    if (!btn) return;
    const input = btn.closest('.password-wrapper').querySelector('input');
    const isHidden = input.type === 'password';
    input.type = isHidden ? 'text' : 'password';
    btn.querySelector('.eye-icon').style.display = isHidden ? 'none' : '';
    btn.querySelector('.eye-off-icon').style.display = isHidden ? '' : 'none';
    btn.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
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

    if (confirm && deleteForm) confirm.addEventListener('click', () => {
        const formData = new FormData(deleteForm);
        fetch(deleteForm.action, { method: 'POST', body: formData })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    window.location.href = data.redirect;
                } else {
                    closePopUp();
                    const messages = {
                        trainer_has_classes: 'This trainer still has classes assigned. Remove or reassign their classes before deleting.',
                        cannot_delete_admin: 'Admin accounts cannot be deleted.',
                    };
                    showWarning(messages[data.error] ?? 'Something went wrong. Please try again.');
                }
            })
            .catch(() => showWarning('Something went wrong. Please try again.'));
    });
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

                const lesson = currentForm.closest('.lesson');
                const badge = lesson.querySelector('.badge');
                const spots = data.available_spots;

                if (action === 'enroll') {
                    button.textContent = 'Unenroll';
                    currentForm.action = currentForm.action.replace('action_enroll', 'action_unenroll');
                    currentForm.dataset.action = 'unenroll';
                    const selfId = lesson.dataset.userId;
                    const selfName = lesson.dataset.userName || '';
                    const addWrap = lesson.querySelector('.add-wrap');
                    if (selfId && addWrap) {
                        addWrap.parentElement.insertBefore(createAttendeeWrap(selfId, selfName, null), addWrap);
                    }
                } else {
                    lesson.querySelector('.attendee-wrap[data-self]')?.remove();
                    button.textContent = 'Enroll';
                    currentForm.action = currentForm.action.replace('action_unenroll', 'action_enroll');
                    currentForm.dataset.action = 'enroll';
                }
                updateEnrollBadge(badge, spots, capacity);
                syncLessonUI(lesson, spots);
            })
            .catch(() => { window.location.href = 'main.php'; });
    });
});

// Attendee avatar menus

function closeAllAttendeePanels() {
    document.querySelectorAll('.attendee-toggle.open').forEach(t => {
        t.classList.remove('open');
        t.closest('.attendee-wrap')?.querySelector('.attendee-menu')?.classList.remove('open');
    });
    document.querySelectorAll('.add-enrollment-btn.open').forEach(b => {
        b.classList.remove('open');
        b.nextElementSibling?.classList.remove('open');
    });
}

document.addEventListener('click', e => {
    const attendeeBtn = e.target.closest('.attendee-toggle');
    const addBtn = e.target.closest('.add-enrollment-btn');
    const insideMenu = e.target.closest('.attendee-menu') || e.target.closest('.add-enrollment-panel');

    if (insideMenu) return;

    if (attendeeBtn) {
        const wrap = attendeeBtn.closest('.attendee-wrap');
        const menu = wrap?.querySelector('.attendee-menu');
        if (!menu) return;

        const isOpen = attendeeBtn.classList.contains('open');

        closeAllAttendeePanels();

        if (!isOpen) {
            attendeeBtn.classList.add('open');
            menu.classList.add('open');
        }
        return;
    }

    if (addBtn) {
        const panel = addBtn.closest('.add-wrap')?.querySelector('.add-enrollment-panel');
        if (!panel) return;

        const wasOpen = addBtn.classList.contains('open');

        closeAllAttendeePanels();

        if (!wasOpen) {
            addBtn.classList.add('open');
            panel.classList.add('open');
            openAddPanel(addBtn, panel);
        }
        return;
    }

    closeAllAttendeePanels();
});

function openAddPanel(btn, panel) {
    const allUsers = JSON.parse(btn.dataset.users || '[]');
    const select = panel.querySelector('.add-user-select');
    const confirmBtn = panel.querySelector('.add-user-btn');

    select.innerHTML = '<option value="" disabled selected>Select user...</option>';
    allUsers.forEach(u => {
        const opt = document.createElement('option');
        opt.value = u.id;
        opt.textContent = u.name;
        select.appendChild(opt);
    });
    select.value = '';

    const fresh = confirmBtn.cloneNode(true);
    confirmBtn.replaceWith(fresh);
    fresh.addEventListener('click', () => {
        const userId = select.value;
        if (!userId) return;
        const user = allUsers.find(u => u.id === userId);
        if (user) adminEnrollUser(btn, user);
    });
}

function adminEnrollUser(addBtn, user) {
    const instanceId = addBtn.dataset.instanceId;
    const fd = new FormData();
    fd.append('user_id', user.id);
    fd.append('instance_id', instanceId);

    fetch('../actions/action_enroll.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (!data.success) { showWarning(data.error || 'Failed to enroll user.'); return; }

            const lesson = addBtn.closest('.lesson');
            const addWrap = addBtn.closest('.add-wrap');

            addWrap.closest('.attendees').insertBefore(createAttendeeWrap(user.id, user.name, instanceId), addWrap);

            const users = JSON.parse(addBtn.dataset.users || '[]');
            addBtn.dataset.users = JSON.stringify(users.filter(u => u.id !== user.id));

            const spots = data.available_spots;
            const capacity = parseInt(lesson.dataset.capacity || '0');
            updateEnrollBadge(lesson.querySelector('.badge'), spots, capacity);
            syncLessonUI(lesson, spots);
            closeAllAttendeePanels();
        })
        .catch(() => showWarning('Failed to enroll user.'));
}

document.addEventListener('click', e => {
    const btn = e.target.closest('[data-remove-enrollment]');
    if (!btn) return;

    const instanceId = btn.dataset.instanceId;
    const userId = btn.dataset.userId;
    const fd = new FormData();
    fd.append('user_id', userId);
    fd.append('instance_id', instanceId);

    fetch('../actions/action_unenroll.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (!data.success) { showWarning(data.error || 'Failed to remove enrollment.'); return; }

            const lesson = btn.closest('.lesson');
            const wrap = btn.closest('.attendee-wrap');
            const userName = wrap.querySelector('.attendee-toggle').title;
            wrap.remove();

            const addBtn = lesson.querySelector('[data-add-toggle]');
            if (addBtn) {
                const users = JSON.parse(addBtn.dataset.users || '[]');
                users.push({ id: userId, name: userName });
                addBtn.dataset.users = JSON.stringify(users);
            }

            const spots = data.available_spots;
            const capacity = parseInt(lesson.dataset.capacity || '0');
            updateEnrollBadge(lesson.querySelector('.badge'), spots, capacity);
            syncLessonUI(lesson, spots);
            closeAllAttendeePanels();
        })
        .catch(err => {
            console.error(err);
            showWarning('Failed to remove enrollment.');
        });
});

function createAttendeeWrap(userId, userName, instanceId) {
    const wrap = document.createElement('div');
    wrap.className = 'attendee-wrap';
    if (!instanceId) wrap.setAttribute('data-self', '');

    const toggle = document.createElement('button');
    toggle.className = 'attendee-toggle';
    toggle.title = userName;
    const img = document.createElement('img');
    img.src = '../../database/images/users/' + userId + '.jpg';
    img.onerror = () => { img.src = '../../database/images/default/user.jpg'; };
    img.alt = userName;
    toggle.appendChild(img);

    const menu = document.createElement('div');
    menu.className = 'attendee-menu';
    menu.innerHTML = (instanceId
        ? '<button class="item danger" data-remove-enrollment data-instance-id="' + instanceId + '" data-user-id="' + userId + '"><i class="ti ti-user-minus"></i> Remove</button>'
        : '') +
        '<a href="profile.php?user_id=' + encodeURIComponent(userId) + '" class="item"><i class="ti ti-user"></i> See profile</a>';
    wrap.appendChild(toggle);
    wrap.appendChild(menu);
    return wrap;
}

function syncLessonUI(lesson, spots) {
    const capacity = parseInt(lesson.dataset.capacity || '0');
    const summary = lesson.querySelector('.attendees-details summary');
    if (summary) summary.textContent = (capacity - spots) + ' enrolled';
    const addBtn = lesson.querySelector('.add-enrollment-btn');
    if (addBtn) {
        const hasUsers = JSON.parse(addBtn.dataset.users || '[]').length > 0;
        addBtn.hidden = spots === 0 || !hasUsers;
    }
    const enrollForm = lesson.querySelector('.enroll-form[data-action="enroll"]');
    if (enrollForm) {
        const btn = enrollForm.querySelector('button');
        btn.disabled = spots === 0;
        btn.textContent = spots === 0 ? 'Full' : 'Enroll';
    }
}

function updateEnrollBadge(badge, spots, capacity) {
    if (!badge) return;
    if (spots === 0) {
        badge.className = 'badge advanced';
        badge.textContent = 'Full';
    } else if (capacity > 0 && spots < capacity / 2) {
        badge.className = 'badge intermediate';
        badge.textContent = spots + ' spots';
    } else {
        badge.className = 'badge beginner';
        badge.textContent = spots + ' spots';
    }
}