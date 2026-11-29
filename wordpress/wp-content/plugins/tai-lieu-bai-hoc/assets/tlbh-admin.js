/* Chọn tệp từ Thư viện media cho hộp "Thông tin tài liệu". */
jQuery(function ($) {
	$('#tlbh-chon-tep').on('click', function (e) {
		e.preventDefault();
		var khung = wp.media({ title: 'Chọn tệp tài liệu', button: { text: 'Dùng tệp này' }, multiple: false });
		khung.on('select', function () {
			var tep = khung.state().get('selection').first().toJSON();
			$('#tlbh_file_id').val(tep.id);
			$('#tlbh-ten-tep').text(tep.filename);
		});
		khung.open();
	});
});
