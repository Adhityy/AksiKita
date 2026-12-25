import axios from 'axios'

const client = axios.create({
  baseURL: 'api.php',
  headers: {
    'Content-Type': 'application/json'
  }
})

export const api = {
  // Bootstrap & Auth
  bootstrap: () => client.get('?action=bootstrap').then(r => r.data),
  login: (payload) => client.post('?action=login', payload).then(r => r.data),
  registerVolunteer: (payload) => client.post('?action=register_volunteer', payload).then(r => r.data),
  registerOrganization: (payload) => client.post('?action=register_organization', payload).then(r => r.data),
  logout: () => client.post('?action=logout').then(r => r.data),
  updateProfile: (payload) => client.post('?action=update_profile', payload).then(r => r.data),
  updateOrganization: (payload) => client.post('?action=update_organization', payload).then(r => r.data),

  // Events & Volunteer Interactions
  toggleBookmark: (eventId) => client.post('?action=toggle_bookmark', { eventId }).then(r => r.data),
  registerEvent: (payload) => client.post('?action=register_event', payload).then(r => r.data),
  unregisterEvent: (eventId) => client.post('?action=unregister_event', { eventId }).then(r => r.data),
  checkInWithCode: (payload) => client.post('?action=checkin_code', payload).then(r => r.data),
  submitReview: (payload) => client.post('?action=submit_review', payload).then(r => r.data),

  // Certificates
  verifyCertificate: (code) => client.get(`?action=verify_certificate&code=${encodeURIComponent(code)}`).then(r => r.data),
  myCertificates: () => client.get('?action=my_certificates').then(r => r.data),

  // Organizer Workspace
  myHostedEvents: () => client.get('?action=my_hosted_events').then(r => r.data),
  createEvent: (payload) => client.post('?action=create_event', payload).then(r => r.data),
  updateEvent: (payload) => client.post('?action=update_event', payload).then(r => r.data),
  regenerateCheckin: (eventId) => client.post('?action=regenerate_checkin', { eventId }).then(r => r.data),
  completeEvent: (eventId) => client.post('?action=complete_event', { eventId }).then(r => r.data),
  deleteEvent: (eventId) => client.post('?action=delete_event', { eventId }).then(r => r.data),
  verifyParticipant: (registrationId) => client.post('?action=verify_participant', { registrationId }).then(r => r.data),
  bulkVerify: (payload) => client.post('?action=bulk_verify', payload).then(r => r.data),
  rejectParticipant: (registrationId) => client.post('?action=reject_participant', { registrationId }).then(r => r.data),

  // Admin Control Center
  adminOverview: () => client.get('?action=admin_overview').then(r => r.data),
  adminVerifyOrg: (payload) => client.post('?action=admin_verify_org', payload).then(r => r.data),
  adminModerateEvent: (payload) => client.post('?action=admin_moderate_event', payload).then(r => r.data)
}

export function extractError(err, fallback = 'Terjadi kesalahan. Silakan coba lagi.') {
  return err?.response?.data?.error || err?.response?.data?.message || fallback
}
