function checkPasswordStrength() {
    const password = document.getElementById('password').value;
    const strengthBar = document.getElementById('strengthBar');
    const strengthText = document.getElementById('strengthText');
    const requirements = {
        length: document.getElementById('req-length'),
        upper: document.getElementById('req-upper'),
        lower: document.getElementById('req-lower'),
        number: document.getElementById('req-number'),
        special: document.getElementById('req-special')
    };
    
    let strength = 0;
    let strengthLabel = '';
    let strengthClass = '';
    
    // Check requirements
    const hasLength = password.length >= 8;
    const hasUpper = /[A-Z]/.test(password);
    const hasLower = /[a-z]/.test(password);
    const hasNumber = /[0-9]/.test(password);
    const hasSpecial = /[^A-Za-z0-9]/.test(password);
    
    // Update requirement indicators
    updateRequirement(requirements.length, hasLength);
    updateRequirement(requirements.upper, hasUpper);
    updateRequirement(requirements.lower, hasLower);
    updateRequirement(requirements.number, hasNumber);
    updateRequirement(requirements.special, hasSpecial);
    
    // Calculate strength
    if (hasLength) strength++;
    if (hasUpper) strength++;
    if (hasLower) strength++;
    if (hasNumber) strength++;
    if (hasSpecial) strength++;
    
    // Determine strength level
    if (strength === 0) {
        strengthLabel = '';
        strengthClass = '';
        strengthBar.style.width = '0%';
    } else if (strength <= 2) {
        strengthLabel = 'Weak';
        strengthClass = 'weak';
        strengthBar.style.width = '33%';
    } else if (strength <= 4) {
        strengthLabel = 'Medium';
        strengthClass = 'medium';
        strengthBar.style.width = '66%';
    } else {
        strengthLabel = 'Strong';
        strengthClass = 'strong';
        strengthBar.style.width = '100%';
    }
    
    // Update UI
    strengthBar.className = 'strength-fill ' + strengthClass;
    strengthText.textContent = strengthLabel;
    strengthText.className = 'strength-text ' + strengthClass;
}

function updateRequirement(element, met) {
    if (met) {
        element.classList.add('met');
        element.classList.remove('unmet');
    } else {
        element.classList.add('unmet');
        element.classList.remove('met');
    }
}

