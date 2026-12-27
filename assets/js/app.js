/**
 * Kampüs Kayıp Eşya — İstemci tarafı temel etkileşimler
 */

document.addEventListener('DOMContentLoaded', function () {
    // Silme veya onay/ret formlarında kullanıcıdan onay alma
    var onayFormlari = document.querySelectorAll('form[data-onay]');
    onayFormlari.forEach(function (form) {
        form.addEventListener('submit', function (olay) {
            var mesaj = form.getAttribute('data-onay') || 'Bu işlemi yapmak istediğinize emin misiniz?';
            if (!window.confirm(mesaj)) {
                olay.preventDefault();
            }
        });
    });
});
