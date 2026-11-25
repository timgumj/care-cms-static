const announcementTrigger = document.querySelector('[data-announcement-open]');
const announcementDialog = document.getElementById('practice-announcement-dialog');
if (announcementTrigger && announcementDialog) {
  announcementTrigger.addEventListener('click', () => announcementDialog.showModal());
}
