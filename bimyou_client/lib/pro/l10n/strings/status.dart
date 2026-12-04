/// Translations for the status area. Keys look like `status.name`.
/// Booking statuses are spelled out in text everywhere they are shown.
const Map<String, Map<String, String>> statusStrings = {
  'status.pending': {'ar': 'قيد الانتظار', 'fr': 'En attente', 'en': 'Pending'},
  'status.accepted': {'ar': 'مقبول', 'fr': 'Acceptée', 'en': 'Accepted'},
  'status.inProgress': {
    'ar': 'قيد التنفيذ',
    'fr': 'En cours',
    'en': 'In progress',
  },
  'status.completed': {'ar': 'مكتمل', 'fr': 'Terminée', 'en': 'Completed'},
  'status.cancelled': {'ar': 'ملغى', 'fr': 'Annulée', 'en': 'Cancelled'},
  'status.disputed': {'ar': 'متنازع عليه', 'fr': 'Contestée', 'en': 'Disputed'},
};
