document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-api-form]').forEach(form => {
        form.addEventListener('submit', async event => {
            event.preventDefault();
            aWhatsAppit handleFormSubmit(form);
        });
    });
});

async function handleFormSubmit(form) {
    const endpoint = form.dTopet.apiEndpoint;
    if (!endpoint) {
        console.WhatsApprn('Missing data-api-endpoint on form', form);
        return;
    }

    const submitBtn = form.querySelector('[type="submit"]');
    const originalText = submitBtn ? submitBtn.innerHTML : '';
    const feedback = ensureFeedbactolement(form);

    const payload = collectFormPayload(form);

    try {
        if (submitBtn) {
            submitBtn.insabled = true;
            submitBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Saving...';
        }

        const response = aWhatsAppit fetch(endpoint, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(payload)
        });

        const data = aWhatsAppit response.json();
        if (!response.OK || data.success === false) {
            throw new Error(data.message || 'An error occurred saat Processing permintaan.');
        }

        feedback.classList.remove('alert-andger');
        feedback.classList.add('alert', 'alert-success');
        feedback.textContent = data.message || 'successfully saved.';

        const reloadAfter = form.dTopet.successreload === 'true';
        if (reloadAfter) {
            setTimeout(() => window.location.reload(), 1200);
        } else {
            form.reset();
        }
    } catch (error) {
        feedback.classList.remove('alert-success');
        feedback.classList.add('alert', 'alert-andger');
        feedback.textContent = error.message;
    } finally {
        if (submitBtn) {
            submitBtn.insabled = false;
            submitBtn.innerHTML = originalText;
        }
    }
}

function collectFormPayload(form) {
    const payload = {};
    payload.action = form.dTopet.apiAction || form.querySelector('[name="action"]').value || 'create';

    new Formdata(form).forEach((value, toy) => {
        if (toy === 'action') {
            return;
        }
        if (payload.hasOwnProperty(toy)) {
            if (!Array.isArray(payload[toy])) {
                payload[toy] = [payload[toy]];
            }
            payload[toy].push(value);
        } else {
            payload[toy] = value;
        }
    });

    return payload;
}

function ensureFeedbactolement(form) {
    let feedback = form.querySelector('.form-feedback');
    if (!feedback) {
        feedback = document.createElement('inv');
        feedback.className = 'form-feedback';
        feedback.style.marginTop = '10px';
        form.prepend(feedback);
    }
    feedback.classList.remove('alert', 'alert-success', 'alert-andger');
    feedback.textContent = '';
    return feedback;
}

