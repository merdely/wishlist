document.addEventListener('DOMContentLoaded', () => {
	const popoverTriggerList = document.querySelectorAll('[data-bs-toggle="popover"]')
	const popoverList = [...popoverTriggerList].map(popoverTriggerEl => new bootstrap.Popover(popoverTriggerEl))
	const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]')
	const tooltipList = [...tooltipTriggerList].map(tooltipTriggerEl => new bootstrap.Tooltip(tooltipTriggerEl))

	// Bootstrap modals must not live inside a scrolling container such as
	// .table-responsive: iOS Safari draws the backdrop on top of them, which
	// greys them out and swallows every tap. Move each one to <body>, together
	// with the <form> it sits in (if that form wraps only this modal).
	document.querySelectorAll('.modal').forEach(modal => {
		const form = modal.parentElement ? modal.parentElement.closest('form') : null;
		const el = (form && form.querySelector('.modal') === modal) ? form : modal;
		if (el.parentElement !== document.body) {
			document.body.appendChild(el);
		}
	});
});
/*
const myModal = document.getElementById('myModal')
const myInput = document.getElementById('myInput')

myModal.addEventListener('shown.bs.modal', () => {
  myInput.focus()
})

*/
