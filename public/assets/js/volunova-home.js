Volunova.init({
  active: 'home',
  onReady: function (user) {
    document.getElementById('userName').textContent = user.nama || '';
    document.getElementById('accountRole').textContent = 'Peran akun: ' + (user.role === 'organizer' ? 'Organizer' : 'Volunteer');
    document.getElementById('organizerWelcome').hidden = user.role !== 'organizer';
    document.getElementById('volunteerRecommendations').hidden = user.role !== 'volunteer';
  }
});
