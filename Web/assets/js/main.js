document.addEventListener("DOMContentLoaded", () => {
    const reservationForm = document.getElementById("reservationForm");
    const calculateBtn = document.getElementById("calculateBtn");
    const submitBtn = document.getElementById("submitBtn");
    const durationSelect = document.getElementById("duration");
    const startTimeInput = document.getElementById("start_time");
    const dateInput = document.getElementById("reservation_date");
    const costPanel = document.getElementById("costBreakdown");
    const costList = document.getElementById("costBreakdownList");
    const costTotal = document.getElementById("costBreakdownTotal");
    const costDownpayment = document.getElementById("downpaymentTotal");
    const costDownpaymentDisplay = document.getElementById("downpaymentTotalDisplay");
    const alertBox = document.getElementById("formAlert");
    const mathCaptchaQuestion = document.getElementById("mathCaptchaQuestion");
    const mathCaptchaAnswer = document.getElementById("mathCaptchaAnswer");
    const purposeSelect = document.getElementById("purpose");
    const personsInput = document.getElementById("persons");
    const countdownContainer = document.getElementById("cancelCountdown");
    const maintenanceWarning = document.getElementById("maintenanceWarning");

    let isSubmitting = false;
    let captchaSolution = null;

    if (maintenanceWarning?.dataset.status === "offline") {
        disableForm("Reservation system temporarily unavailable. Please try again later.");
    }

    function disableForm(message) {
        if (!reservationForm) return;
        reservationForm.querySelectorAll("input, select, button, textarea").forEach((el) => {
            el.disabled = true;
        });
        showAlert(message || "Form disabled.", "error");
    }

    // Date picker restriction: today or future dates only
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    const minDate = today.toISOString().split("T")[0];
    if (dateInput) {
        dateInput.min = minDate;
    }

    // Generate math captcha
    function generateCaptcha() {
        const a = Math.floor(Math.random() * 9) + 1;
        const b = Math.floor(Math.random() * 9) + 1;
        captchaSolution = a + b;
        mathCaptchaQuestion.textContent = `${a} + ${b} = ?`;
        mathCaptchaAnswer.value = "";
    }

    generateCaptcha();

    // Countdown for cancel window (demo)
    if (countdownContainer) {
        updateCountdown();
        setInterval(updateCountdown, 60 * 1000);
    }

    function updateCountdown() {
        const now = new Date();
        const nextDay = new Date();
        nextDay.setHours(13, 0, 0, 0); // 1 PM
        if (now.getHours() >= 13) {
            nextDay.setDate(nextDay.getDate() + 1);
        }
        const diff = nextDay - now;
        const hours = Math.floor(diff / (1000 * 60 * 60));
        const minutes = Math.floor((diff / (1000 * 60)) % 60);
        countdownContainer.textContent = `${hours}h ${minutes}m until next cancel window closes`;
    }

    function showAlert(message, type = "error") {
        if (!alertBox) return;
        alertBox.textContent = message;
        alertBox.classList.remove("alert-error", "alert-success", "show");
        alertBox.classList.add(type === "success" ? "alert-success" : "alert-error", "show");
    }

    function resetAlert() {
        if (!alertBox) return;
        alertBox.classList.remove("show");
        alertBox.textContent = "";
    }

    function parseTime(input) {
        const match = input.trim().match(/^(\d{1,2}):(\d{2})\s*(AM|PM)$/i);
        if (!match) return null;
        let [_, hour, minute, meridian] = match;
        hour = parseInt(hour, 10);
        minute = parseInt(minute, 10);
        if (hour < 1 || hour > 12 || minute < 0 || minute > 59) return null;
        if (meridian.toUpperCase() === "PM" && hour !== 12) hour += 12;
        if (meridian.toUpperCase() === "AM" && hour === 12) hour = 0;
        return { hour, minute };
    }

    function timeToMinutes({ hour, minute }) {
        return hour * 60 + minute;
    }

    function enforceDurationLimit() {
        const time = parseTime(startTimeInput.value);
        if (!time) return;
        const startMinutes = timeToMinutes(time);
        const closingMinutes = timeToMinutes({ hour: 1, minute: 0 }); // 1:00 AM -> 60 minutes
        const closingBoundary = 24 * 60 + closingMinutes; // 25th hour

        Array.from(durationSelect.options).forEach((option) => {
            const hours = parseInt(option.value, 10);
            if (!hours) return;
            const endMinutes = startMinutes + hours * 60;
            const normalizedEnd = endMinutes < startMinutes ? endMinutes + 24 * 60 : endMinutes;
            if (normalizedEnd > closingBoundary) {
                option.disabled = true;
            } else {
                option.disabled = false;
            }
        });
    }

    if (startTimeInput && durationSelect) {
        ["change", "blur", "keyup"].forEach((evt) => {
            startTimeInput.addEventListener(evt, enforceDurationLimit);
        });
    }

    if (personsInput && purposeSelect) {
        personsInput.addEventListener("input", () => {
            const persons = Number(personsInput.value);
            if (purposeSelect.value === "Function" && persons > 20) {
                showAlert("Function bookings are exclusive but limited to 20 persons.", "error");
            } else if (persons > 20) {
                showAlert("Maximum capacity is 20 persons.", "error");
            } else {
                resetAlert();
            }
        });
    }

    function buildCostBreakdown(data) {
        if (!data) return;
        costList.innerHTML = "";

        const rows = [
            { label: "Base Rate (₱50/hr)", value: data.base_cost },
            { label: "Equipment", value: data.equipment_cost },
            { label: "Minimum Fee Adjustment", value: data.minimum_fee_applied ? data.minimum_fee_adjustment : 0 },
        ];

        rows.forEach((row) => {
            if (Number(row.value) <= 0) return;
            const li = document.createElement("li");
            li.innerHTML = `<span>${row.label}</span><strong>₱${Number(row.value).toFixed(2)}</strong>`;
            costList.appendChild(li);
        });

        costTotal.textContent = `₱${Number(data.total_cost).toFixed(2)}`;
        costDownpayment.textContent = `₱${Number(data.downpayment_amount).toFixed(2)}`;
        if (costDownpaymentDisplay) {
            costDownpaymentDisplay.textContent = Number(data.downpayment_amount).toFixed(2);
        }
        costPanel.classList.add("active");
    }

    async function calculateEstimate() {
        resetAlert();
        if (!validateForm(false)) return;

        calculateBtn.disabled = true;
        calculateBtn.dataset.loading = "true";
        calculateBtn.innerHTML = `<span class="loading-indicator" aria-hidden="true"></span>`;

        try {
            const formData = new FormData(reservationForm);
            const response = await fetch("backend/controllers/calculate_cost.php", {
                method: "POST",
                body: formData,
            });
            const result = await response.json();

            if (!response.ok || result.error) {
                throw new Error(result.error || "Unable to calculate cost.");
            }
            buildCostBreakdown(result);
        } catch (error) {
            console.error(error);
            showAlert(error.message || "Something went wrong.", "error");
        } finally {
            calculateBtn.disabled = false;
            calculateBtn.dataset.loading = "false";
            calculateBtn.textContent = "Calculate Estimate";
        }
    }

    async function submitReservation(event) {
        event.preventDefault();
        resetAlert();

        if (isSubmitting) return;
        isSubmitting = true;

        if (!validateForm(true)) return;

        submitBtn.disabled = true;
        submitBtn.dataset.loading = "true";
        submitBtn.innerHTML = `<span class="loading-indicator" aria-hidden="true"></span> Submitting...`;

        try {
            const formData = new FormData(reservationForm);
            const response = await fetch("backend/controllers/process_reservation.php", {
                method: "POST",
                body: formData,
            });
            const result = await response.json();

            if (!response.ok || result.error) {
                throw new Error(result.error || "Unable to submit reservation.");
            }

            showAlert(result.message || "Reservation submitted. Status: Pending Admin Approval.", "success");
            costPanel.classList.remove("active");
            reservationForm.reset();
            generateCaptcha();
            enforceDurationLimit();
        } catch (error) {
            console.error(error);
            showAlert(error.message || "Reservation failed.", "error");
        } finally {
            submitBtn.disabled = false;
            submitBtn.dataset.loading = "false";
            submitBtn.textContent = "Submit Reservation";
            isSubmitting = false;
        }
    }

    function validateForm(checkCaptcha) {
        const fullName = reservationForm.full_name.value.trim();
        const date = reservationForm.reservation_date.value;
        const time = reservationForm.start_time.value.trim();
        const duration = Number(reservationForm.duration.value);
        const persons = Number(reservationForm.persons.value);
        const studentId = reservationForm.student_id.value.trim();
        const email = reservationForm.email.value.trim();
        const phone = reservationForm.phone.value.trim();

        const nameRegex = /^[A-Za-zÀ-ÿ\s'.-]+$/;
        if (!nameRegex.test(fullName)) {
            showAlert("Full name should contain letters, spaces, apostrophes, or hyphens only.");
            return false;
        }

        const timeParsed = parseTime(time);
        if (!timeParsed) {
            showAlert("Please enter a valid start time (e.g., 1:30 PM).");
            return false;
        }

        const minutes = timeToMinutes(timeParsed);
        const openingMinutes = timeToMinutes({ hour: 13, minute: 0 });
        const closingMinutes = timeToMinutes({ hour: 1, minute: 0 }) + 24 * 60;
        const normalizedMinutes = minutes < openingMinutes ? minutes + 24 * 60 : minutes;

        if (normalizedMinutes < openingMinutes || normalizedMinutes > closingMinutes) {
            showAlert("Outside operating hours (1:00 PM – 1:00 AM).");
            return false;
        }

        if (!duration || duration < 1 || duration > 12) {
            showAlert("Duration must be between 1 and 12 hours.");
            return false;
        }

        const endMinutes = normalizedMinutes + duration * 60;
        if (endMinutes > closingMinutes) {
            showAlert("Duration exceeds operating hours (past 1:00 AM).");
            return false;
        }

        if (!date) {
            showAlert("Reservation date is required.");
            return false;
        }

        const selectedDate = new Date(date);
        if (selectedDate < today) {
            showAlert("Reservation date must be today or in the future.");
            return false;
        }

        if (!persons || persons < 1 || persons > 20) {
            showAlert("Number of persons must be between 1 and 20.");
            return false;
        }

        if (!studentId) {
            showAlert("Student ID is required.");
            return false;
        }

        if (!email.includes("@")) {
            showAlert("A valid email is required.");
            return false;
        }

        if (!/^[0-9]{7,15}$/.test(phone)) {
            showAlert("Phone number should contain digits only (7-15 digits).");
            return false;
        }

        if (checkCaptcha) {
            const answer = Number(mathCaptchaAnswer.value.trim());
            if (answer !== captchaSolution) {
                showAlert("Incorrect captcha answer. Please try again.");
                generateCaptcha();
                return false;
            }
        }

        return true;
    }

    if (calculateBtn) {
        calculateBtn.addEventListener("click", (event) => {
            event.preventDefault();
            calculateEstimate();
        });
    }

    if (reservationForm) {
        reservationForm.addEventListener("submit", submitReservation);
    }
});

