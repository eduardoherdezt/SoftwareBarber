// API endpoint - change this to match your server
const API_URL = 'api/';
let bookingDatePicker;
const bookingState = {
    month: new Date(new Date().getFullYear(), new Date().getMonth(), 1),
    days: {},
    selectedDate: '',
    selectedTime: '',
    requestId: 0
};

// Load services on page load
document.addEventListener('DOMContentLoaded', function() {
    loadServices();
    loadGallery();
    loadBusinessHours();
    setupBookingForm();
    setupMobileMenu();
});

function loadBusinessHours() {
    const hoursElement = document.getElementById('businessHours');
    fetch(API_URL + 'business_hours.php')
        .then(async response => {
            const data = await response.json();
            if (!response.ok || !data.success) {
                throw new Error(data.message || 'Unable to load business hours.');
            }
            return data;
        })
        .then(data => {
            const names = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
            hoursElement.textContent = data.days.map((day, index) =>
                names[index] + ': ' + (day.open === null
                    ? 'Closed'
                    : formatBookingTime(day.open) + '–' + formatBookingTime(day.close))
            ).join(' | ');
        })
        .catch(error => {
            console.error('Error loading business hours:', error);
            hoursElement.textContent = 'Hours unavailable. Please contact us.';
        });
}

// Load services from database
function loadServices() {
    fetch(API_URL + 'get_services.php')
        .then(response => response.json())
        .then(data => {
            const servicesContainer = document.getElementById('servicesContainer');
            const serviceSelect = document.getElementById('serviceSelect');
            
            servicesContainer.innerHTML = '';
            
            data.forEach(service => {
                // Add to services grid
                const serviceCard = document.createElement('div');
                serviceCard.className = 'service-card';
                serviceCard.innerHTML = `
                    <h3>${service.name}</h3>
                    <p>${service.description}</p>
                    <div class="service-price">$${parseFloat(service.price).toFixed(2)}</div>
                    <div class="service-duration">⏱️ ${service.duration} minutes</div>
                `;
                servicesContainer.appendChild(serviceCard);
                
                // Add to booking dropdown
                const option = document.createElement('option');
                option.value = service.id;
                option.textContent = `${service.name} - $${parseFloat(service.price).toFixed(2)}`;
                serviceSelect.appendChild(option);
            });
        })
        .catch(error => console.error('Error loading services:', error));
}

// Load gallery
function loadGallery() {
    fetch(API_URL + 'get_gallery.php')
        .then(response => response.json())
        .then(data => {
            const galleryContainer = document.getElementById('galleryContainer');
            
            if (data.length === 0) {
                // Show placeholder gallery if no images exist
                galleryContainer.innerHTML = `
                    <div class="gallery-item">
                        <div class="gallery-comparison">
                            <div>
                                <div class="gallery-image">📸</div>
                                <div class="gallery-label">Before</div>
                            </div>
                            <div>
                                <div class="gallery-image">📸</div>
                                <div class="gallery-label">After</div>
                            </div>
                        </div>
                        <div class="gallery-title">Fade Transformation</div>
                    </div>
                    <div class="gallery-item">
                        <div class="gallery-comparison">
                            <div>
                                <div class="gallery-image">📸</div>
                                <div class="gallery-label">Before</div>
                            </div>
                            <div>
                                <div class="gallery-image">📸</div>
                                <div class="gallery-label">After</div>
                            </div>
                        </div>
                        <div class="gallery-title">Beard Grooming</div>
                    </div>
                    <div class="gallery-item">
                        <div class="gallery-comparison">
                            <div>
                                <div class="gallery-image">📸</div>
                                <div class="gallery-label">Before</div>
                            </div>
                            <div>
                                <div class="gallery-image">📸</div>
                                <div class="gallery-label">After</div>
                            </div>
                        </div>
                        <div class="gallery-title">Classic Haircut</div>
                    </div>
                `;
            } else {
                galleryContainer.innerHTML = '';
                data.forEach(item => {
                    const galleryItem = document.createElement('div');
                    galleryItem.className = 'gallery-item';
                    galleryItem.innerHTML = `
                        <div class="gallery-comparison">
                            <div>
                                <div class="gallery-image">${item.before_image || '📸'}</div>
                                <div class="gallery-label">Before</div>
                            </div>
                            <div>
                                <div class="gallery-image">${item.after_image || '📸'}</div>
                                <div class="gallery-label">After</div>
                            </div>
                        </div>
                        <div class="gallery-title">${item.title}</div>
                    `;
                    galleryContainer.appendChild(galleryItem);
                });
            }
        })
        .catch(error => console.error('Error loading gallery:', error));
}

// Setup booking form
function setupBookingForm() {
    const form = document.getElementById('bookingForm');
    const serviceSelect = document.getElementById('serviceSelect');
    const changeServiceButton = document.getElementById('changeBookingService');
    const changeDateButton = document.getElementById('changeBookingDate');
    const changeTimeButton = document.getElementById('changeBookingTime');
    const bookingDateInput = document.getElementById('bookingDatePicker');
    const calendarStatus = document.getElementById('bookingCalendarStatus');

    if (typeof window.flatpickr !== 'function') {
        calendarStatus.textContent = 'The date picker could not load. Please refresh the page and try again.';
    } else {
        bookingDatePicker = window.flatpickr(bookingDateInput, {
            dateFormat: 'Y-m-d',
            inline: true,
            minDate: 'today',
            locale: { firstDayOfWeek: 1 },
            disable: [function(date) {
                const dateKey = getBookingDateKey(date.getFullYear(), date.getMonth(), date.getDate());
                const dayData = bookingState.days[dateKey];
                return !dayData || !dayData.available;
            }],
            onChange: function(selectedDates, dateString) {
                if (dateString) {
                    selectBookingDate(dateString);
                }
            },
            onMonthChange: function(selectedDates, dateString, instance) {
                bookingState.month = new Date(instance.currentYear, instance.currentMonth, 1);
                loadBookingAvailability();
            },
            onDayCreate: function(selectedDates, dateString, instance, dayElement) {
                const date = dayElement.dateObj;
                const dateKey = getBookingDateKey(date.getFullYear(), date.getMonth(), date.getDate());
                const dayData = bookingState.days[dateKey];
                if (dayData && dayData.available) {
                    dayElement.classList.add('booking-date-available');
                }
            }
        });
    }

    serviceSelect.addEventListener('change', function() {
        if (!serviceSelect.value) {
            resetBookingPicker();
            return;
        }

        const selectedOption = serviceSelect.options[serviceSelect.selectedIndex];
        document.getElementById('bookingServiceSummary').textContent = selectedOption.textContent;
        serviceSelect.hidden = true;
        changeServiceButton.hidden = false;
        bookingState.selectedDate = '';
        bookingState.selectedTime = '';
        if (bookingDatePicker) {
            bookingDatePicker.clear(false);
        }
        document.getElementById('selectedBookingDate').hidden = true;
        document.getElementById('selectedBookingTime').hidden = true;
        document.getElementById('bookingTimeSection').hidden = true;
        setBookingContactFieldsEnabled(false);
        document.getElementById('bookingCalendar').hidden = false;
        loadBookingAvailability();
    });

    changeServiceButton.addEventListener('click', function() {
        serviceSelect.hidden = false;
        changeServiceButton.hidden = true;
        serviceSelect.focus();
    });

    changeDateButton.addEventListener('click', function() {
        bookingState.selectedDate = '';
        bookingState.selectedTime = '';
        document.getElementById('selectedBookingDate').hidden = true;
        document.getElementById('selectedBookingTime').hidden = true;
        document.getElementById('bookingTimeSection').hidden = true;
        document.getElementById('bookingCalendar').hidden = false;
        setBookingContactFieldsEnabled(false);
        if (bookingDatePicker) {
            bookingDatePicker.clear(false);
            bookingDatePicker.redraw();
        }
    });

    changeTimeButton.addEventListener('click', function() {
        bookingState.selectedTime = '';
        document.getElementById('selectedBookingTime').hidden = true;
        document.getElementById('bookingTimeSection').hidden = false;
        setBookingContactFieldsEnabled(false);
        renderBookingTimeSlots();
    });

    form.addEventListener('submit', function(e) {
        e.preventDefault();

        const submitButton = document.getElementById('submitBooking');
        const countryCode = document.getElementById('bookingCountryCode').value;
        const phoneNumber = document.getElementById('clientPhone').value.trim();
        const fullPhone = countryCode + phoneNumber.replace(/[\s()-]/g, '');
        const formData = {
            name: document.getElementById('clientName').value,
            phone: fullPhone,
            service_id: serviceSelect.value,
            date: bookingState.selectedDate,
            time: bookingState.selectedTime
        };

        submitButton.disabled = true;
        submitButton.textContent = 'Booking...';
        fetch(API_URL + 'book_appointment.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(formData)
        })
        .then(async response => {
            const data = await response.json();
            if (data.success) {
                return data;
            }

            if (response.status === 409) {
                loadBookingAvailability();
            }
            throw new Error(data.message || 'Could not book appointment.');
        })
        .then(() => {
            showMessage('✅ Appointment booked successfully! We will contact you soon.', 'success');
            form.reset();
            resetBookingPicker();
        })
        .catch(error => {
            showMessage('❌ ' + error.message, 'error');
        })
        .finally(() => {
            submitButton.disabled = false;
            submitButton.textContent = 'Confirm Appointment';
        });
    });
}

function getBookingMonthKey(date) {
    return date.getFullYear() + '-' + String(date.getMonth() + 1).padStart(2, '0');
}

function getBookingDateKey(year, month, day) {
    return year + '-' + String(month + 1).padStart(2, '0') + '-' + String(day).padStart(2, '0');
}

function parseBookingDate(dateKey) {
    const parts = dateKey.split('-').map(Number);
    return new Date(parts[0], parts[1] - 1, parts[2]);
}

function loadBookingAvailability() {
    const serviceId = document.getElementById('serviceSelect').value;
    if (!serviceId) {
        return;
    }

    const calendarStatus = document.getElementById('bookingCalendarStatus');
    if (!bookingDatePicker) {
        calendarStatus.textContent = 'The date picker could not load. Please refresh the page and try again.';
        return;
    }

    const monthKey = getBookingMonthKey(bookingState.month);
    const requestId = ++bookingState.requestId;
    bookingState.days = {};
    calendarStatus.textContent = 'Checking available dates…';
    if (bookingDatePicker) {
        bookingDatePicker.redraw();
    }

    fetch(API_URL + 'booking_availability.php?service_id=' + encodeURIComponent(serviceId) +
        '&month=' + encodeURIComponent(monthKey))
        .then(async response => {
            const data = await response.json();
            if (!response.ok || !data.success) {
                throw new Error(data.message || 'Unable to load appointment availability.');
            }
            return data;
        })
        .then(data => {
            if (requestId !== bookingState.requestId) {
                return;
            }
            bookingState.days = data.days;
            calendarStatus.textContent = 'Choose a highlighted date to see available times.';
            if (bookingDatePicker) {
                bookingDatePicker.redraw();
            }
            if (bookingState.selectedDate) {
                const selectedDateData = bookingState.days[bookingState.selectedDate];
                const selectedSlot = selectedDateData && selectedDateData.slots.find(function(slot) {
                    return slot.time === bookingState.selectedTime;
                });
                if (!selectedSlot || !selectedSlot.available) {
                    bookingState.selectedTime = '';
                    document.getElementById('selectedBookingTime').hidden = true;
                    document.getElementById('bookingTimeSection').hidden = false;
                    setBookingContactFieldsEnabled(false);
                }
                renderBookingTimeSlots();
            }
        })
        .catch(error => {
            if (requestId !== bookingState.requestId) {
                return;
            }
            calendarStatus.textContent = error.message;
            if (bookingDatePicker) {
                bookingDatePicker.redraw();
            }
        });
}

function selectBookingDate(dateKey) {
    bookingState.selectedDate = dateKey;
    bookingState.selectedTime = '';

    const date = parseBookingDate(dateKey);
    document.getElementById('bookingDateSummary').textContent =
        new Intl.DateTimeFormat('en-US', {
            weekday: 'long',
            month: 'long',
            day: 'numeric',
            year: 'numeric'
        }).format(date);
    document.getElementById('selectedBookingDate').hidden = false;
    document.getElementById('selectedBookingTime').hidden = true;
    document.getElementById('bookingCalendar').hidden = true;
    document.getElementById('bookingTimeSection').hidden = false;
    document.getElementById('bookingNoTimes').hidden = true;
    setBookingContactFieldsEnabled(false);
    renderBookingTimeSlots();
}

function renderBookingTimeSlots() {
    const slotsContainer = document.getElementById('bookingTimeSlots');
    const dayData = bookingState.days[bookingState.selectedDate];
    slotsContainer.innerHTML = '';

    if (!dayData || dayData.slots.length === 0) {
        document.getElementById('bookingNoTimes').hidden = false;
        return;
    }

    dayData.slots.forEach(slot => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'booking-time-slot';
        button.disabled = !slot.available;
        button.textContent = formatBookingTime(slot.time);
        button.setAttribute('aria-label', formatBookingTime(slot.time) +
            (slot.available ? ', available' : ', booked'));
        button.setAttribute('aria-pressed', slot.time === bookingState.selectedTime ? 'true' : 'false');

        if (!slot.available) {
            button.classList.add('is-booked');
        } else {
            button.addEventListener('click', function() {
                bookingState.selectedTime = slot.time;
                document.getElementById('bookingTimeSummary').textContent = formatBookingTime(slot.time);
                document.getElementById('selectedBookingTime').hidden = false;
                document.getElementById('bookingTimeSection').hidden = true;
                setBookingContactFieldsEnabled(true);
            });
        }
        slotsContainer.appendChild(button);
    });
}

function formatBookingTime(time) {
    const parts = time.split(':').map(Number);
    const date = new Date();
    date.setHours(parts[0], parts[1], 0, 0);
    return new Intl.DateTimeFormat('en-US', {
        hour: 'numeric',
        minute: '2-digit'
    }).format(date);
}

function setBookingContactFieldsEnabled(enabled) {
    const contactFields = document.getElementById('bookingContactFields');
    contactFields.hidden = !enabled;
    contactFields.querySelectorAll('input, select, button').forEach(field => {
        field.disabled = !enabled;
    });
}

function resetBookingPicker() {
    const serviceSelect = document.getElementById('serviceSelect');
    serviceSelect.value = '';
    serviceSelect.hidden = false;
    document.getElementById('changeBookingService').hidden = true;
    document.getElementById('bookingServiceSummary').textContent =
        'Select a service to see available appointments';
    document.getElementById('bookingCalendarStatus').textContent = 'Select a service to see available dates.';
    document.getElementById('bookingCalendar').hidden = true;
    document.getElementById('selectedBookingDate').hidden = true;
    document.getElementById('selectedBookingTime').hidden = true;
    document.getElementById('bookingTimeSection').hidden = true;
    document.getElementById('bookingContactFields').hidden = true;
    setBookingContactFieldsEnabled(false);
    bookingState.days = {};
    bookingState.selectedDate = '';
    bookingState.selectedTime = '';
    bookingState.requestId++;
    if (bookingDatePicker) {
        bookingDatePicker.clear(false);
    }
}

// Show message feedback
function showMessage(message, type) {
    const messageDiv = document.getElementById('bookingMessage');
    messageDiv.textContent = message;
    messageDiv.className = type;
    setTimeout(() => {
        messageDiv.className = '';
    }, 5000);
}

// Mobile menu toggle
function setupMobileMenu() {
    const hamburger = document.querySelector('.hamburger');
    const navMenu = document.querySelector('.nav-menu');
    
    if (hamburger) {
        hamburger.addEventListener('click', function() {
            navMenu.style.display = navMenu.style.display === 'flex' ? 'none' : 'flex';
            navMenu.style.flexDirection = 'column';
            navMenu.style.position = 'absolute';
            navMenu.style.top = '70px';
            navMenu.style.left = '0';
            navMenu.style.right = '0';
            navMenu.style.backgroundColor = 'rgba(0, 0, 0, 0.95)';
            navMenu.style.gap = '1rem';
            navMenu.style.padding = '2rem 1rem';
            navMenu.style.zIndex = '999';
        });
        
        // Close menu when link is clicked
        document.querySelectorAll('.nav-link').forEach(link => {
            link.addEventListener('click', function() {
                navMenu.style.display = 'none';
            });
        });
    }
}

// Smooth scroll for navigation links
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        const href = this.getAttribute('href');
        if (href !== '#') {
            e.preventDefault();
            const target = document.querySelector(href);
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        }
    });
});

// ===== REWARDS SYSTEM =====

function openRewardsModal() {
    const modal = document.getElementById('rewardsModal');
    modal.style.display = 'block';
    document.body.style.overflow = 'hidden';
}

function closeRewardsModal() {
    const modal = document.getElementById('rewardsModal');
    modal.style.display = 'none';
    document.body.style.overflow = 'auto';
    // Reset form
    document.getElementById('rewardsForm').style.display = 'block';
    document.getElementById('rewardsDisplay').style.display = 'none';
    document.getElementById('rewardsPhone').value = '';
    document.getElementById('rewardsName').value = '';
    document.getElementById('rewardsName').value = '';
    document.getElementById('rewardsMessage').textContent = '';
    document.getElementById('rewardsMessage').className = '';
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('rewardsModal');
    if (event.target === modal) {
        closeRewardsModal();
    }
}

function registerOrGetRewards() {
    // This function no longer used - replaced by SMS verification flow
}

// Step 1: Send verification code via SMS (using Twilio Verify API)
function sendVerificationCode() {
    const countryCode = document.getElementById('countryCode').value;
    const phoneNumber = document.getElementById('rewardsPhone').value.trim();
    const name = document.getElementById('rewardsName').value.trim();
    const messageDiv = document.getElementById('rewardsMessage');
    const button = document.querySelector('.rewards-form button');
    
    if (!phoneNumber) {
        messageDiv.textContent = '❌ Please enter your phone number';
        messageDiv.className = 'rewards-message error';
        return;
    }
    
    // Disable button during sending
    if (button) {
        button.disabled = true;
        button.textContent = 'Sending...';
    }
    
    const formData = new FormData();
    formData.append('action', 'send_code');
    formData.append('phone_number', phoneNumber);
    formData.append('country_code', countryCode);
    formData.append('verification_method', 'sms');
    if (name) {
        formData.append('customer_name', name);
    }
    
    fetch(API_URL + 'verification_api.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.text();
    })
    .then(text => {
        try {
            const data = JSON.parse(text);
            if (data.success) {
                // Store phone for verification (Twilio Verify handles the code internally)
                window.verificationPhone = data.phone;
                window.verificationMethod = 'sms';
                
                // Show verification form
                document.getElementById('rewardsForm').style.display = 'none';
                document.getElementById('verificationForm').style.display = 'block';
                
                messageDiv.textContent = '✅ Verification code sent! Check your SMS.';
                messageDiv.className = 'rewards-message success';
            } else {
                messageDiv.textContent = '❌ ' + (data.error || 'Failed to send code');
                messageDiv.className = 'rewards-message error';
                if (button) {
                    button.disabled = false;
                    button.textContent = 'Send Verification Code';
                }
            }
        } catch (e) {
            console.error('JSON Parse error:', e);
            console.error('Response text:', text);
            messageDiv.textContent = '❌ Server error. Please try again.';
            messageDiv.className = 'rewards-message error';
            if (button) {
                button.disabled = false;
                button.textContent = 'Send Verification Code';
            }
        }
    })
    .catch(error => {
        console.error('Error:', error);
        messageDiv.textContent = '❌ Connection error. Please try again.';
        messageDiv.className = 'rewards-message error';
        if (button) {
            button.disabled = false;
            button.textContent = 'Send Verification Code';
        }
    });
}

// Timer for verification code expiry
let verificationTimerInterval;
function startVerificationTimer() {
    let timeLeft = 300; // 5 minutes in seconds
    
    verificationTimerInterval = setInterval(() => {
        timeLeft--;
        
        const minutes = Math.floor(timeLeft / 60);
        const seconds = timeLeft % 60;
        document.getElementById('timerDisplay').textContent = 
            minutes + ':' + (seconds < 10 ? '0' : '') + seconds;
        
        // Change color when less than 1 minute
        const timerDiv = document.querySelector('.verification-timer');
        if (timeLeft < 60) {
            timerDiv.className = 'verification-timer warning';
        }
        
        if (timeLeft <= 0) {
            clearInterval(verificationTimerInterval);
            timerDiv.className = 'verification-timer expired';
            document.getElementById('timerDisplay').textContent = 'EXPIRED';
            document.querySelector('.verification-form button:first-of-type').disabled = true;
        }
    }, 1000);
}

// Step 2: Verify the code
function verifyCode() {
    const code = document.getElementById('verificationCode').value.trim();
    const messageDiv = document.getElementById('rewardsMessage');
    
    if (!code || code.length !== 6) {
        messageDiv.textContent = '❌ Please enter a valid 6-digit code';
        messageDiv.className = 'rewards-message error';
        return;
    }
    
    // Extract phone and country code from stored verification phone
    // window.verificationPhone is already in format: +525551234567
    const countryCode = document.getElementById('countryCode').value;
    const phoneNumber = document.getElementById('rewardsPhone').value.trim();
    
    const formData = new FormData();
    formData.append('action', 'verify_code');
    formData.append('phone_number', phoneNumber);
    formData.append('country_code', countryCode);
    formData.append('verification_code', code);
    
    fetch(API_URL + 'verification_api.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (!response.ok) {
            return response.text().then(text => {
                throw new Error(`HTTP ${response.status}: ${text}`);
            });
        }
        return response.text();
    })
    .then(text => {
        try {
            const data = JSON.parse(text);
            if (data.success) {
                clearInterval(verificationTimerInterval);
                
                // Hide verification input, verify button, and change phone button
                const verificationForm = document.getElementById('verificationForm');
                const changePhoneBtn = document.querySelector('button[onclick="goBackToPhoneForm()"]');
                const verifyBtn = document.querySelector('button[onclick="verifyCode()"]');
                
                if (verificationForm) verificationForm.style.display = 'none';
                if (changePhoneBtn) changePhoneBtn.style.display = 'none';
                if (verifyBtn) verifyBtn.style.display = 'none';
                
                // Now get the rewards info
                getRewardsAfterVerification();
                
                messageDiv.textContent = '✅ ' + data.message;
                messageDiv.className = 'rewards-message success';
            } else {
                messageDiv.textContent = '❌ ' + (data.error || 'Verification failed');
                messageDiv.className = 'rewards-message error';
            }
        } catch (e) {
            console.error('JSON Parse error:', e);
            console.error('Response text:', text);
            messageDiv.textContent = '❌ Server error. Please try again.';
            messageDiv.className = 'rewards-message error';
        }
    })
    .catch(error => {
        console.error('Error:', error);
        messageDiv.textContent = '❌ Connection error. Please try again.';
        messageDiv.className = 'rewards-message error';
    });
}

// Get rewards info after successful verification
function getRewardsAfterVerification() {
    const formData = new FormData();
    formData.append('action', 'get_rewards');
    formData.append('phone_number', window.verificationPhone);
    
    fetch(API_URL + 'rewards_api.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            displayRewardsInfo(data.data);
        }
    })
    .catch(error => console.error('Error:', error));
}

// Go back to phone form
function goBackToPhoneForm() {
    clearInterval(verificationTimerInterval);
    document.getElementById('verificationForm').style.display = 'none';
    document.getElementById('rewardsForm').style.display = 'block';
    document.getElementById('rewardsMessage').textContent = '';
    document.getElementById('rewardsMessage').className = '';
    document.getElementById('verificationCode').value = '';
    
    // Reset the "Send Verification Code" button
    const button = document.querySelector('.rewards-form button');
    if (button) {
        button.disabled = false;
        button.textContent = 'Send Verification Code';
    }
}

function displayRewardsInfo(customer) {
    const verificationForm = document.getElementById('verificationForm');
    const display = document.getElementById('rewardsDisplay');
    const freeMessage = document.getElementById('freeMessage');
    
    // Hide form, show display
    verificationForm.style.display = 'none';
    display.style.display = 'block';
    
    // Update customer info
    document.getElementById('displayName').textContent = customer.customer_name || 'Customer';
    document.getElementById('displayTotalCuts').textContent = customer.total_cuts;
    document.getElementById('displayFreeCuts').textContent = customer.free_cuts_earned;
    
    // Calculate progress
    const progress = customer.progress || (customer.total_cuts % 7);
    const progressPercent = (progress / 7) * 100;
    document.getElementById('progressBar').style.width = progressPercent + '%';
    document.getElementById('progressText').textContent = progress + ' of 7 cuts';
    
    // Generate cut indicators
    const indicators = document.getElementById('cutIndicators');
    indicators.innerHTML = '';
    for (let i = 1; i <= 7; i++) {
        const indicator = document.createElement('div');
        indicator.className = 'cut-indicator';
        
        if (i === 7 && progress >= 6) {
            // 7th cut (free)
            indicator.className += ' free';
            indicator.textContent = '🎁';
        } else if (i <= progress) {
            // Earned cuts
            indicator.className += ' earned';
            indicator.textContent = '✓';
        } else {
            // Pending cuts
            indicator.textContent = i;
        }
        
        indicators.appendChild(indicator);
    }
    
    // Show free message if applicable
    if (customer.is_free_cut_ready) {
        freeMessage.style.display = 'block';
    } else {
        freeMessage.style.display = 'none';
    }
}

// Go back to home / close rewards
function goBackToHome() {
    // Hide rewards section and scroll to home
    const rewardsSection = document.getElementById('rewards');
    if (rewardsSection) {
        rewardsSection.scrollIntoView({ behavior: 'smooth' });
    }
    
    // Reset the rewards form
    document.getElementById('rewardsForm').style.display = 'block';
    document.getElementById('verificationForm').style.display = 'none';
    document.getElementById('rewardsDisplay').style.display = 'none';
    document.getElementById('rewardsMessage').textContent = '';
    document.getElementById('rewardsMessage').className = '';
    document.getElementById('rewardsPhone').value = '';
    document.getElementById('verificationCode').value = '';
    
    // Reset the "Send Verification Code" button
    const button = document.querySelector('.rewards-form button');
    if (button) {
        button.disabled = false;
        button.textContent = 'Send Verification Code';
    }
    
    // Clear timer
    clearInterval(verificationTimerInterval);
}
