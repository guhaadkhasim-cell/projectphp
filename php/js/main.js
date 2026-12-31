(function () {
    var toggle = document.getElementById("nav-toggle");
    var nav = document.getElementById("nav-links");
    if (toggle && nav) {
        toggle.addEventListener("click", function () {
            var open = nav.classList.toggle("is-open");
            toggle.setAttribute("aria-expanded", open ? "true" : "false");
        });
    }

    var timer = document.getElementById("session-timer");
    if (timer) {
        var left = parseInt(timer.getAttribute("data-remaining"), 10) || 0;
        var label = timer.querySelector("span");
        var tick = function () {
            if (left <= 0) {
                window.location.href = timer.getAttribute("data-login");
                return;
            }
            var minutes = Math.floor(left / 60);
            var seconds = left % 60;
            label.textContent = minutes + ":" + (seconds < 10 ? "0" : "") + seconds;
            if (left <= 60) {
                timer.classList.add("is-warning");
            }
            left -= 1;
            window.setTimeout(tick, 1000);
        };
        tick();
    }

    document.querySelectorAll("input[type='file'][data-preview]").forEach(function (input) {
        input.addEventListener("change", function () {
            var preview = document.getElementById(input.getAttribute("data-preview"));
            var file = input.files && input.files[0];
            if (!preview || !file) {
                return;
            }
            preview.src = URL.createObjectURL(file);
            preview.classList.remove("preview-hidden");
        });
    });

    document.querySelectorAll("form[data-validate]").forEach(function (form) {
        form.addEventListener("submit", function (event) {
            var valid = true;
            form.querySelectorAll(".field-error.js").forEach(function (node) {
                node.remove();
            });

            var sexBox = form.querySelector("[data-sex]");
            if (sexBox && !form.querySelector("input[name='sex']:checked")) {
                valid = false;
                addError(sexBox, "Select a sex.");
            }

            form.querySelectorAll("[data-rule]").forEach(function (input) {
                var value = (input.value || "").trim();
                var optional = input.hasAttribute("data-optional-password") && value === "";
                if (optional) {
                    return;
                }
                var message = "";
                input.getAttribute("data-rule").split("|").forEach(function (rule) {
                    if (message) {
                        return;
                    }
                    if (rule === "required" && value === "") {
                        message = "This field is required.";
                    } else if (rule === "email" && value !== "" && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
                        message = "Enter a valid email address.";
                    } else if (rule === "username" && value !== "" && !/^[A-Za-z0-9_]{3,30}$/.test(value)) {
                        message = "Use 3 to 30 letters, numbers, or underscores.";
                    } else if (rule === "phone" && value !== "" && !/^\+?[0-9][0-9\s-]{6,18}$/.test(value)) {
                        message = "Enter a valid phone number.";
                    } else if (rule === "password" && value !== "" && (value.length < 8 || !/[A-Za-z]/.test(value) || !/\d/.test(value))) {
                        message = "Use at least 8 characters with a letter and a number.";
                    } else if (rule.indexOf("match:") === 0) {
                        var other = form.querySelector(rule.slice(6));
                        if (other && value !== other.value) {
                            message = "Passwords do not match.";
                        }
                    }
                });
                if (message) {
                    valid = false;
                    addError(input, message);
                }
            });

            if (!valid) {
                event.preventDefault();
            }
        });
    });

    function addError(target, message) {
        var note = document.createElement("p");
        note.className = "field-error js";
        note.textContent = message;
        target.insertAdjacentElement("afterend", note);
    }
})();
