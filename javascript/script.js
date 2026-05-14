// Header toggle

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

// Register page

const registerPic = document.querySelector('#profilepic');
if (registerPic && !document.querySelector('#edit-toggle')) {
    setupAvatarPreview(registerPic, document.querySelector('form .avatar label'));
}

// Profile page

const editToggle = document.querySelector('#edit-toggle');
if (editToggle) {
    const profileInfo = document.querySelector('.profile .info-box');
    const profileEdit = document.querySelector('.profile .edit');
    const profileImg = profileInfo.querySelector('img');
    const avatarLabel = profileEdit.querySelector('.avatar label');
    const trainerClasses = document.querySelector('.profile .classes');
    const profilePic = document.querySelector('#profilepic');
    const originalSrc = profileImg.src;

    editToggle.addEventListener('click', function () {
        const isEditing = profileEdit.style.display === 'none';
        if (isEditing) {
            profileInfo.style.display = 'none';
            profileEdit.style.display = '';
            if (trainerClasses) trainerClasses.style.display = 'none';
            editToggle.textContent = 'Cancel';
        } else {
            profileImg.src = originalSrc;
            avatarLabel.style.backgroundImage = `url(${originalSrc})`;
            profilePic.value = '';
            profileInfo.style.display = '';
            profileEdit.style.display = 'none';
            if (trainerClasses) trainerClasses.style.display = '';
            editToggle.textContent = 'Edit Profile';
        }
    });

    if (profilePic) {
        setupAvatarPreview(profilePic, avatarLabel, src => { profileImg.src = src; });
    }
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
                if (!data.success) { document.location.assign('../pages/login.php'); return; }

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
            .catch(() => { document.location.assign('../pages/classes.php'); });
    });
});
