document.addEventListener('DOMContentLoaded', () => {
    const formRegEL = document.getElementById('register-form');
    const messageArea = document.getElementById('messageArea');

    formRegEL.addEventListener('submit', function (event) {
        event.preventDefault();

        const fioInput = document.getElementById('register-fullname').value;
        const emailInput = document.getElementById('register-email').value;
        const phoneInput = document.getElementById('register-phone').value;
        const passwordInput = document.getElementById('register-password').value;
        const passwordTrueInput = document.getElementById('registr-confirm-password').value;

        if (passwordInput !== passwordTrueInput) {
            messageArea.textContent = "Ошибка: Пароли не совпадают!";
            messageArea.style.color = "red";
            return;
        }

        const registrationData = {
            FIO: fioInput,
            email: emailInput,
            phoneNum: phoneInput,
            password: passwordInput,
            passwordTrue: passwordTrueInput
        };

        const jsonPayload = JSON.stringify(registrationData, null, 2);

        console.log("Данные готовы к отправке (JSON):");
        console.log(jsonPayload);

        messageArea.textContent = "Данные успешно собраны и готовы к отправке (см. консоль разработчика).";
        messageArea.style.color = "green";
    });
});
