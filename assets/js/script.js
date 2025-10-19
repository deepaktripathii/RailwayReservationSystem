// Form validation and client-side logic

// Toast notification function
function showToast(message, type = 'info') {
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.textContent = message;
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.remove();
    }, 5000);
}

// Popup modal functions
function showBookingConfirmationModal(data) {
    const modal = document.createElement('div');
    modal.className = 'modal show';
    modal.innerHTML = `
        <div class="modal-content">
            <button class="modal-close" onclick="closeModal(this)">&times;</button>
            <div class="modal-header">
                <span class="modal-icon success">✅</span>
                <h2 class="modal-title">Booking Confirmed!</h2>
                <p class="modal-message">Your train ticket has been successfully booked.</p>
            </div>
            <div class="modal-details">
                <h4>Booking Details</h4>
                <div class="pnr">PNR: ${data.pnr}</div>
                <p><strong>Passenger:</strong> ${data.passenger_name}</p>
                <p><strong>Train:</strong> ${data.train_number}</p>
                <p><strong>Route:</strong> ${data.source} → ${data.destination}</p>
                <p><strong>Date:</strong> ${data.travel_date}</p>
                <p><strong>Class:</strong> ${data.class} | <strong>Seats:</strong> ${data.seats}</p>
                ${data.total_fare ? `<p style="font-size:1.1rem; font-weight:700; color: var(--success);"><strong>Total Fare:</strong> ₹${data.total_fare}</p>` : ''}
                <p><strong>Email Status:</strong> ${data.email_sent ? '✅ Confirmation email sent' : '❌ Email failed'}</p>
            </div>
            <div class="modal-buttons">
                <button class="btn btn-primary" onclick="copyPNR('${data.pnr}')">Copy PNR</button>
                <button class="btn btn-secondary" onclick="goToStatus()">Check Status</button>
                <button class="btn btn-secondary" onclick="closeModal(this)">Close</button>
            </div>
        </div>
    `;
    document.body.appendChild(modal);
    
    // Auto-close after 10 seconds
    setTimeout(() => {
        if (modal.parentNode) {
            modal.remove();
        }
    }, 10000);
}

function showCancellationModal(data) {
    const modal = document.createElement('div');
    modal.className = 'modal show';
    modal.innerHTML = `
        <div class="modal-content">
            <button class="modal-close" onclick="closeModal(this)">&times;</button>
            <div class="modal-header">
                <span class="modal-icon success">✅</span>
                <h2 class="modal-title">Ticket Cancelled!</h2>
                <p class="modal-message">Your booking has been successfully cancelled.</p>
            </div>
            <div class="modal-details">
                <h4>Cancellation Details</h4>
                <div class="pnr">PNR: ${data.pnr}</div>
                <p><strong>Refund Status:</strong> Processing</p>
                <p><strong>Refund Amount:</strong> ₹${data.refund_amount || 'Calculating...'}</p>
                <p><strong>Processing Time:</strong> 7-10 working days</p>
                <p><strong>Refund Method:</strong> Original payment method</p>
            </div>
            <div class="modal-buttons">
                <button class="btn btn-primary" onclick="copyPNR('${data.pnr}')">Copy PNR</button>
                <button class="btn btn-secondary" onclick="closeModal(this)">Close</button>
            </div>
        </div>
    `;
    document.body.appendChild(modal);
    
    // Auto-close after 8 seconds
    setTimeout(() => {
        if (modal.parentNode) {
            modal.remove();
        }
    }, 8000);
}

function closeModal(button) {
    const modal = button.closest('.modal');
    modal.remove();
}

// Close modal when clicking outside
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal')) {
        e.target.remove();
    }
});

// Close modal with Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        const modal = document.querySelector('.modal.show');
        if (modal) {
            modal.remove();
        }
    }
});

function copyPNR(pnr) {
    navigator.clipboard.writeText(pnr).then(() => {
        showToast('PNR copied to clipboard!', 'success');
    }).catch(() => {
        showToast('Failed to copy PNR', 'error');
    });
}

function goToStatus() {
    window.location.href = 'status.html';
}

// Loading state function
function setLoadingState(form, isLoading) {
    const submitBtn = form.querySelector('button[type="submit"]');
    if (isLoading) {
        submitBtn.dataset.originalText = submitBtn.textContent;
        submitBtn.textContent = 'Processing...';
        submitBtn.disabled = true;
    } else {
        submitBtn.textContent = submitBtn.dataset.originalText || 'Submit';
        submitBtn.disabled = false;
    }
}

// Form validation with CSS classes
function validateField(field, isValid, message = '') {
    const formGroup = field.closest('.form-group');
    const errorText = formGroup.querySelector('.form-error-text');
    
    if (isValid) {
        field.classList.remove('input-error');
        field.classList.add('input-success');
        if (errorText) errorText.remove();
    } else {
        field.classList.remove('input-success');
        field.classList.add('input-error');
        if (!errorText && message) {
            const errorDiv = document.createElement('div');
            errorDiv.className = 'form-error-text';
            errorDiv.textContent = message;
            formGroup.appendChild(errorDiv);
        }
    }
}

document.addEventListener('DOMContentLoaded', function() {
    // Set minimum date to today for date inputs
    const dateInputs = document.querySelectorAll('input[type="date"]');
    const today = new Date().toISOString().split('T')[0];
    dateInputs.forEach(input => {
        input.setAttribute('min', today);
    });

    // Auto-fill booking form from search results
    const selectedTrain = sessionStorage.getItem('selectedTrain');
    if (selectedTrain) {
        try {
            const train = JSON.parse(selectedTrain);
            const trainNumberField = document.getElementById('train_number');
            const sourceField = document.getElementById('source');
            const destinationField = document.getElementById('destination');
            const classField = document.getElementById('class');
            const bookingTypeBadge = document.getElementById('bookingTypeBadge');
            const bookingTypeField = document.getElementById('booking_type');
            
            if (trainNumberField) trainNumberField.value = train.train_number;
            if (sourceField) sourceField.value = train.source;
            if (destinationField) destinationField.value = train.destination;
            if (classField) classField.value = train.class;
            if (bookingTypeBadge && train.booking_type) {
                bookingTypeBadge.textContent = `(${train.booking_type === 'WAITLIST' ? 'Waitlist Booking' : 'Confirmed Booking'})`;
            }
            if (bookingTypeField && train.booking_type) {
                bookingTypeField.value = train.booking_type;
            }
            
            // Clear the stored data
            sessionStorage.removeItem('selectedTrain');
        } catch (e) {
            console.error('Error parsing selected train:', e);
        }
    }

    // Phone number validation
    const phoneInputs = document.querySelectorAll('input[type="tel"]');
    phoneInputs.forEach(input => {
        input.addEventListener('input', function(e) {
            this.value = this.value.replace(/\D/g, '').slice(0, 10);
            const isValid = this.value.length === 10;
            validateField(this, isValid, isValid ? '' : 'Please enter a valid 10-digit phone number');
        });
    });

    // PNR validation (10 digits)
    const pnrInputs = document.querySelectorAll('input[name="pnr"]');
    pnrInputs.forEach(input => {
        input.addEventListener('input', function(e) {
            this.value = this.value.replace(/\D/g, '').slice(0, 10);
            const isValid = this.value.length === 10;
            validateField(this, isValid, isValid ? '' : 'PNR must be exactly 10 digits');
        });
    });

    // Train number validation
    const trainInputs = document.querySelectorAll('input[name="train_number"]');
    trainInputs.forEach(input => {
        input.addEventListener('input', function(e) {
            this.value = this.value.replace(/\D/g, '').slice(0, 5);
            const isValid = this.value.length >= 4;
            validateField(this, isValid, isValid ? '' : 'Train number must be at least 4 digits');
        });
    });

    // Email validation
    const emailInputs = document.querySelectorAll('input[type="email"]');
    emailInputs.forEach(input => {
        input.addEventListener('blur', function(e) {
            const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            const isValid = emailPattern.test(this.value);
            validateField(this, isValid, isValid ? '' : 'Please enter a valid email address');
        });
    });

    // Search form submission
    const searchForm = document.getElementById('searchForm');
    if (searchForm) {
        searchForm.addEventListener('submit', function(e) {
            e.preventDefault();
            setLoadingState(this, true);
            const formData = new FormData(this);
            
            fetch('app/search_train.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                displaySearchResults(data);
                if (!data.success) {
                    showToast(data.message || 'No trains found', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('An error occurred while searching for trains', 'error');
            })
            .finally(() => {
                setLoadingState(this, false);
            });
        });
    }

    // Passenger list dynamic UI
    const passengerList = document.getElementById('passengerList');
    const seatsInput = document.getElementById('seats');
    const addPassengerBtn = document.getElementById('addPassengerBtn');

    function createPassengerRow(index) {
        const wrapper = document.createElement('div');
        wrapper.className = 'form-row passenger-row';
        wrapper.dataset.index = String(index);
        wrapper.innerHTML = `
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="passenger_name_item" required placeholder="As per ID proof">
            </div>
            <div class="form-group">
                <label>Age</label>
                <input type="number" name="age_item" min="1" max="120" required>
            </div>
            <div class="form-group">
                <label>Gender</label>
                <select name="gender_item" required>
                    <option value="">Select Gender</option>
                    <option value="Male">Male</option>
                    <option value="Female">Female</option>
                    <option value="Other">Other</option>
                </select>
            </div>
            <div class="form-group" style="align-self: end;">
                <button type="button" class="btn btn-secondary remove-passenger">Remove</button>
            </div>
        `;
        return wrapper;
    }

    function ensurePassengerCount(desired) {
        if (!passengerList) return;
        const current = passengerList.querySelectorAll('.passenger-row').length;
        if (current < desired) {
            for (let i = current; i < desired; i++) {
                passengerList.appendChild(createPassengerRow(i + 1));
            }
        } else if (current > desired) {
            for (let i = current; i > desired; i--) {
                const last = passengerList.querySelector('.passenger-row:last-of-type');
                if (last) last.remove();
            }
        }
        // Hide remove buttons if only 1 passenger
        passengerList.querySelectorAll('.remove-passenger').forEach(btn => {
            btn.style.display = passengerList.querySelectorAll('.passenger-row').length > 1 ? '' : 'none';
        });
    }

    function getPassengerNamesFromForm() {
        if (!passengerList) return [];
        const names = [];
        passengerList.querySelectorAll('.passenger-row input[name="passenger_name_item"]').forEach(input => {
            const trimmed = input.value.trim();
            if (trimmed) names.push(trimmed);
        });
        return names;
    }

    // Initialize passenger rows when on booking page
    if (passengerList) {
        ensurePassengerCount(1);
    }

    if (seatsInput && passengerList) {
        seatsInput.addEventListener('input', function() {
            const value = Math.max(1, Math.min(6, Number(this.value || 1)));
            this.value = String(value);
            ensurePassengerCount(value);
        });
    }

    if (addPassengerBtn && seatsInput && passengerList) {
        addPassengerBtn.addEventListener('click', function() {
            const current = passengerList.querySelectorAll('.passenger-row').length;
            const desired = Math.min(6, current + 1);
            ensurePassengerCount(desired);
            if (seatsInput) seatsInput.value = String(desired);
        });
    }

    if (passengerList) {
        passengerList.addEventListener('click', function(e) {
            const target = e.target;
            if (target && target.classList && target.classList.contains('remove-passenger')) {
                const row = target.closest('.passenger-row');
                if (row) row.remove();
                const remaining = passengerList.querySelectorAll('.passenger-row').length;
                if (seatsInput) seatsInput.value = String(Math.max(1, remaining));
                ensurePassengerCount(Math.max(1, remaining));
            }
        });
    }

    // Booking form submission
    const bookingForm = document.getElementById('bookingForm');
    if (bookingForm) {
        bookingForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            if (!validateBookingForm()) {
                return;
            }

            // Validate passenger count vs seats and non-empty names
            const seatsField = document.getElementById('seats');
            const desiredSeats = seatsField ? Number(seatsField.value || 1) : 1;
            const passengerNames = getPassengerNamesFromForm();
            if (passengerNames.length !== desiredSeats) {
                showToast('Passenger count must match number of seats', 'error');
                return;
            }
            if (passengerNames.some(n => n.length < 2)) {
                showToast('Please enter valid full names for all passengers', 'error');
                return;
            }

            setLoadingState(this, true);
            const formData = new FormData(this);
            // Replace/ensure passenger_name with a combined string for backend compatibility
            formData.delete('passenger_name');
            formData.append('passenger_name', passengerNames.join(', '));

            // Provide representative age and gender for backend (DB requires non-null)
            const ageInputs = document.querySelectorAll('.passenger-row input[name="age_item"]');
            const genderSelects = document.querySelectorAll('.passenger-row select[name="gender_item"]');
            const repAge = ageInputs.length ? ageInputs[0].value : '';
            const repGender = genderSelects.length ? genderSelects[0].value : '';
            if (formData.has('age')) formData.delete('age');
            if (formData.has('gender')) formData.delete('gender');
            if (repAge) formData.append('age', repAge);
            if (repGender) formData.append('gender', repGender);
            
            fetch('app/book_ticket.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Show popup modal with booking details
                    showBookingConfirmationModal({
                        pnr: data.pnr,
                        passenger_name: formData.get('passenger_name'),
                        train_number: formData.get('train_number'),
                        source: formData.get('source'),
                        destination: formData.get('destination'),
                        travel_date: formData.get('travel_date'),
                        class: formData.get('class'),
                        seats: formData.get('seats'),
                        email_sent: data.email_sent,
                        total_fare: data.total_fare
                    });
                } else {
                    showToast('Booking failed: ' + data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('An error occurred while booking the ticket', 'error');
            })
            .finally(() => {
                setLoadingState(this, false);
            });
        });
    }

    // Cancel form submission
    const cancelForm = document.getElementById('cancelForm');
    if (cancelForm) {
        cancelForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            if (!confirm('Are you sure you want to cancel this ticket?')) {
                return;
            }

            setLoadingState(this, true);
            const formData = new FormData(this);
            
            fetch('app/cancel_ticket.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Show popup modal with cancellation details
                    showCancellationModal({
                        pnr: formData.get('pnr'),
                        refund_amount: data.refund_amount
                    });
                    this.reset();
                } else {
                    showToast('Cancellation failed: ' + data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('An error occurred while cancelling the ticket', 'error');
            })
            .finally(() => {
                setLoadingState(this, false);
            });
        });
    }

    // Status form submission
    const statusForm = document.getElementById('statusForm');
    if (statusForm) {
        statusForm.addEventListener('submit', function(e) {
            e.preventDefault();
            setLoadingState(this, true);
            const formData = new FormData(this);
            
            fetch('app/status_check.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                displayStatus(data);
                if (!data.success) {
                    showToast(data.message || 'No booking found with this PNR', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('An error occurred while checking status', 'error');
            })
            .finally(() => {
                setLoadingState(this, false);
            });
        });
    }
});

// Display search results
function displaySearchResults(data) {
    const resultsDiv = document.getElementById('results');
    
    if (data.success && data.trains && data.trains.length > 0) {
        let html = '<h3 style="text-align: center; margin: 2rem 0; color: var(--primary);">🚂 Available Trains</h3>';
        data.trains.forEach(train => {
            const seatStatus = train.available_seats > 10 ? 'Available' : train.available_seats > 0 ? 'Few Seats Left' : 'Waitlist';
            const seatClass = train.available_seats > 10 ? 'success' : train.available_seats > 0 ? 'warning' : 'danger';
            const isWaitlist = train.available_seats <= 0;
            
            html += `
                <div class="result-card">
                    <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 1rem;">
                        <h4 style="color: var(--primary); margin: 0;">${train.train_name}</h4>
                        <span class="status-badge ${seatClass}">${seatStatus}</span>
                    </div>
                    <p><strong>Train Number:</strong> ${train.train_number}</p>
                    <p><strong>Route:</strong> ${train.source} → ${train.destination}</p>
                    <p><strong>Departure:</strong> ${train.departure_time} | <strong>Arrival:</strong> ${train.arrival_time}</p>
                    <p><strong>Class:</strong> ${train.class} | <strong>Available Seats:</strong> ${train.available_seats}</p>
                    <p style="font-size: 1.2rem; font-weight: bold; color: var(--success);"><strong>Fare:</strong> ₹${train.fare}</p>
                    ${isWaitlist
                        ? `<button onclick="fillBookingFormWaitlist('${train.train_number}', '${train.source}', '${train.destination}', '${train.class}')" class="btn btn-secondary">Join Waitlist</button>`
                        : `<button onclick="fillBookingForm('${train.train_number}', '${train.source}', '${train.destination}', '${train.class}')" class="btn btn-primary">Book Now</button>`}
                </div>
            `;
        });
        resultsDiv.innerHTML = html;
    } else {
        resultsDiv.innerHTML = '<div class="result-card"><p style="text-align: center; color: var(--gray);">🔍 No trains found for the selected route and date.</p></div>';
    }
}

// Fill booking form with selected train details
function fillBookingForm(trainNumber, source, destination, classType) {
    // Store train details in sessionStorage
    sessionStorage.setItem('selectedTrain', JSON.stringify({
        train_number: trainNumber,
        source: source,
        destination: destination,
        class: classType,
        booking_type: 'CONFIRMED'
    }));
    
    // Redirect to booking page
    window.location.href = 'book_ticket.html';
}

function fillBookingFormWaitlist(trainNumber, source, destination, classType) {
    sessionStorage.setItem('selectedTrain', JSON.stringify({
        train_number: trainNumber,
        source: source,
        destination: destination,
        class: classType,
        booking_type: 'WAITLIST'
    }));
    window.location.href = 'book_ticket.html';
}

// Display booking status
function displayStatus(data) {
    const statusDiv = document.getElementById('statusResult');
    
    if (data.success && data.booking) {
        const booking = data.booking;
        const statusClass = booking.status.toLowerCase().replace(' ', '-');
        // Compute journey duration if departure/arrival are available (HH:MM 24h)
        let journeyDuration = '';
        if (booking.departure_time && booking.arrival_time) {
            const [dH, dM] = booking.departure_time.split(':').map(Number);
            const [aH, aM] = booking.arrival_time.split(':').map(Number);
            let dep = dH * 60 + dM;
            let arr = aH * 60 + aM;
            if (!Number.isNaN(dep) && !Number.isNaN(arr)) {
                if (arr < dep) arr += 24 * 60; // crosses midnight
                const mins = arr - dep;
                const h = Math.floor(mins / 60);
                const m = mins % 60;
                journeyDuration = `${h}h ${m}m`;
            }
        }
        
        statusDiv.innerHTML = `
            <div class="status-card">
                <h3>Booking Details</h3>
                <span class="status-badge ${statusClass}">${booking.status}</span>
                <p><strong>PNR:</strong> ${booking.pnr}</p>
                <p><strong>Train:</strong> ${booking.train_name} (${booking.train_number})</p>
                <p><strong>Passenger:</strong> ${booking.passenger_name}</p>
                <p><strong>From:</strong> ${booking.source} <strong>To:</strong> ${booking.destination}</p>
                ${booking.departure_time ? `<p><strong>Departure:</strong> ${booking.departure_time}</p>` : ''}
                ${booking.arrival_time ? `<p><strong>Arrival:</strong> ${booking.arrival_time}</p>` : ''}
                ${journeyDuration ? `<p><strong>Duration:</strong> ${journeyDuration}</p>` : ''}
                <p><strong>Journey Date:</strong> ${booking.travel_date}</p>
                <p><strong>Class:</strong> ${booking.class} | <strong>Seats:</strong> ${booking.seats}</p>
                <p><strong>Booking Date:</strong> ${booking.booking_date}</p>
            </div>
        `;
    } else {
        statusDiv.innerHTML = '<div class="result-card"><p>No booking found with this PNR number.</p></div>';
    }
}

// Validate booking form
function validateBookingForm() {
    const phone = document.getElementById('phone');
    const email = document.getElementById('email');
    const trainNumber = document.getElementById('train_number');
    const pnr = document.getElementById('pnr');
    
    let isValid = true;
    
    if (phone && phone.value.length !== 10) {
        validateField(phone, false, 'Please enter a valid 10-digit phone number');
        isValid = false;
    }
    
    if (email) {
        const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailPattern.test(email.value)) {
            validateField(email, false, 'Please enter a valid email address');
            isValid = false;
        }
    }
    
    if (trainNumber && trainNumber.value.length < 4) {
        validateField(trainNumber, false, 'Train number must be at least 4 digits');
        isValid = false;
    }
    
    if (pnr && pnr.value.length !== 10) {
        validateField(pnr, false, 'PNR must be exactly 10 digits');
        isValid = false;
    }
    
    if (!isValid) {
        showToast('Please fix the errors above', 'error');
    }
    
    return isValid;
}