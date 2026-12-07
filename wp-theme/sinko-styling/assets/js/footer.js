(() => {
  const modal = document.getElementById("newsletter-capture");
  if (!modal) return;

  const openButtons = document.querySelectorAll('[data-capture-open="newsletter"]');
  const closeButtons = modal.querySelectorAll("[data-capture-close]");
  const backdrop = modal.querySelector(".sinko-capture__backdrop");

  const openModal = () => {
    modal.hidden = false;
    document.body.classList.add("sinko-capture-open");
    const firstInput = modal.querySelector("input");
    if (firstInput) firstInput.focus();
  };

  const closeModal = () => {
    modal.hidden = true;
    document.body.classList.remove("sinko-capture-open");
  };

  openButtons.forEach((btn) => btn.addEventListener("click", openModal));
  closeButtons.forEach((btn) => btn.addEventListener("click", closeModal));
  if (backdrop) backdrop.addEventListener("click", closeModal);

  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape" && !modal.hidden) closeModal();
  });

  const shouldOpenFromResponse =
    window.location.hash === "#newsletter-capture" &&
    new URLSearchParams(window.location.search).has("footer_lead");
  if (shouldOpenFromResponse) openModal();
})();
