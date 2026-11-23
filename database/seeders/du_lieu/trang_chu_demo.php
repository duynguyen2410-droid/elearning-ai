<?php

/*
 * Nội dung mẫu cho TrangChuDemoSeeder. Mọi bản ghi tạo ra đều có slug "demo-" hoặc email "@demo.edumind.test"
 * để XoaDuLieuDemoSeeder nhận diện và xóa sạch.
 *
 * Khóa "giang_vien" của mỗi khóa học: tên khóa trong mục giang_vien, hoặc "hien_co:N" nghĩa là giảng viên
 * thật thứ N (sắp theo id) đang có trong hệ thống; nếu chưa có giảng viên thật thì dùng giảng viên demo.
 *
 * Câu hỏi đề thi: [nội dung, [A, B, C, D], chỉ số đáp án đúng, giải thích, mức độ].
 */

return [
    'giang_vien' => [
        'khoa' => [
            'ho_va_ten' => 'Trần Minh Khoa',
            'email'     => 'tran.minh.khoa@demo.edumind.test',
            'gioi_thieu' => 'Phụ trách các học phần cơ sở dữ liệu và quản trị dự án phần mềm. Thích giải thích kiến thức bằng ví dụ từ các hệ thống quen thuộc.',
        ],
        'ha' => [
            'ho_va_ten' => 'Lê Thu Hà',
            'email'     => 'le.thu.ha@demo.edumind.test',
            'gioi_thieu' => 'Giảng dạy kỹ năng giao tiếp và tiếng Anh công sở, chú trọng thực hành qua tình huống thực tế.',
        ],
        'bao' => [
            'ho_va_ten' => 'Phạm Quốc Bảo',
            'email'     => 'pham.quoc.bao@demo.edumind.test',
            'gioi_thieu' => 'Giảng dạy kinh tế vi mô và khởi nghiệp, quan tâm tới cách áp dụng lý thuyết vào dự án của sinh viên.',
        ],
    ],

    // slug_hien_co: danh mục thật đang có, giữ nguyên; nếu không tìm thấy thì tạo bản demo thay thế.
    'danh_muc' => [
        'web' => [
            'slug_hien_co' => 'lap-trinh-web-tri-tue-nhan-tao',
            'ten'   => 'Lập trình Web & Trí tuệ nhân tạo',
            'mo_ta' => 'Lập trình web, cơ sở dữ liệu và các nền tảng của trí tuệ nhân tạo.',
            'thu_tu' => 1,
            'mau'   => '#2F4A3A',
        ],
        'dai_cuong' => [
            'slug_hien_co' => 'cac-mon-hoc-dai-cuong',
            'ten'   => 'Các Môn Học Đại Cương',
            'mo_ta' => 'Các môn nền tảng dành cho sinh viên năm nhất và năm hai.',
            'thu_tu' => 2,
            'mau'   => '#3E5560',
        ],
        'ky_nang' => [
            'slug'  => 'demo-ky-nang-mem',
            'ten'   => 'Kỹ năng mềm',
            'mo_ta' => 'Giao tiếp, quản lý thời gian và làm việc nhóm cho học tập lẫn công việc.',
            'thu_tu' => 3,
            'mau'   => '#6B4A33',
        ],
        'kinh_te' => [
            'slug'  => 'demo-kinh-te-quan-tri',
            'ten'   => 'Kinh tế – Quản trị',
            'mo_ta' => 'Kiến thức nền về kinh tế học, khởi nghiệp và quản lý dự án.',
            'thu_tu' => 4,
            'mau'   => '#5A6B3A',
        ],
    ],

    'khoa_hoc' => [
        /* ---------------- Lập trình Web & Trí tuệ nhân tạo ---------------- */
        [
            'slug' => 'demo-co-so-du-lieu-mysql',
            'danh_muc' => 'web',
            'giang_vien' => 'khoa',
            'tieu_de' => 'Cơ sở dữ liệu với MySQL',
            'cap_do' => 'trung_binh',
            'mo_ta' => 'Thiết kế bảng, viết truy vấn SELECT và ghép dữ liệu giữa các bảng bằng JOIN trên MySQL.',
            'gioi_thieu' => [
                'Khóa học giới thiệu mô hình cơ sở dữ liệu quan hệ và cách MySQL lưu trữ dữ liệu dưới dạng bảng, hàng và cột.',
                'Bạn sẽ luyện viết truy vấn SELECT có điều kiện, sắp xếp kết quả và ghép dữ liệu từ nhiều bảng bằng JOIN.',
                'Mỗi bài có phần tóm tắt để trợ lý AI giải đáp và đề luyện tập đi kèm.',
            ],
            'chuong' => [
                [
                    'tieu_de' => 'Nền tảng mô hình quan hệ',
                    'mo_ta' => 'Bảng, hàng, cột và các loại khóa.',
                    'bai' => [
                        [
                            'tieu_de' => 'Bảng, khóa chính và khóa ngoại',
                            'phut' => 20,
                            'noi_dung' => 'Trong mô hình quan hệ, dữ liệu được tổ chức thành các bảng. Mỗi bảng mô tả một loại đối tượng, ví dụ sinh viên hoặc lớp học; mỗi hàng là một bản ghi, mỗi cột là một thuộc tính. Khóa chính là cột hoặc nhóm cột xác định duy nhất từng hàng, không được trùng và không được để trống. Trong MySQL, khóa chính thường là cột số nguyên có thuộc tính AUTO_INCREMENT. Khóa ngoại là cột trỏ tới khóa chính của bảng khác, dùng để thể hiện quan hệ, chẳng hạn mỗi sinh viên thuộc về một lớp. Khi khai báo FOREIGN KEY, MySQL với bộ máy InnoDB sẽ từ chối các giá trị không tồn tại ở bảng được tham chiếu. Nhờ vậy dữ liệu giữa các bảng luôn nhất quán.',
                            'tom_tat' => 'Mô hình quan hệ lưu dữ liệu trong bảng gồm hàng và cột. Khóa chính xác định duy nhất mỗi hàng, không trùng và không rỗng, thường dùng AUTO_INCREMENT. Khóa ngoại tham chiếu khóa chính của bảng khác để biểu diễn quan hệ; InnoDB kiểm tra ràng buộc này và từ chối giá trị không tồn tại, giúp dữ liệu giữa các bảng luôn nhất quán.',
                        ],
                    ],
                ],
                [
                    'tieu_de' => 'Truy vấn dữ liệu',
                    'mo_ta' => 'Đọc, lọc, sắp xếp và ghép dữ liệu.',
                    'bai' => [
                        [
                            'tieu_de' => 'Truy vấn SELECT, WHERE và ORDER BY',
                            'phut' => 25,
                            'noi_dung' => 'Câu lệnh SELECT dùng để đọc dữ liệu từ bảng. Dạng cơ bản là SELECT danh_sách_cột FROM tên_bảng; dấu * nghĩa là lấy tất cả các cột. Mệnh đề WHERE lọc các hàng thỏa điều kiện, ví dụ WHERE diem >= 5. Có thể kết hợp nhiều điều kiện bằng AND, OR và dùng LIKE để so khớp mẫu, trong đó % đại diện cho chuỗi bất kỳ và _ đại diện cho đúng một ký tự. Mệnh đề ORDER BY sắp xếp kết quả, mặc định tăng dần (ASC), thêm DESC để giảm dần. LIMIT giới hạn số hàng trả về. Thứ tự viết đúng là SELECT, FROM, WHERE, ORDER BY rồi LIMIT. Khi lọc các hàng chưa có giá trị phải dùng IS NULL thay vì dấu bằng, vì phép so sánh với NULL không cho kết quả đúng.',
                            'tom_tat' => 'SELECT đọc dữ liệu từ bảng; dấu * lấy mọi cột. WHERE lọc hàng theo điều kiện, kết hợp bằng AND hoặc OR; LIKE so khớp mẫu với % là chuỗi bất kỳ và _ là đúng một ký tự. ORDER BY sắp xếp, mặc định tăng dần ASC, thêm DESC để giảm dần. LIMIT giới hạn số hàng. Thứ tự viết: SELECT, FROM, WHERE, ORDER BY, LIMIT. Kiểm tra giá trị rỗng phải dùng IS NULL.',
                            'de_thi' => [
                                ['Ký tự đại diện nào trong LIKE khớp với đúng một ký tự?', ['%', '_', '*', '?'], 1, 'Trong MySQL, _ khớp đúng một ký tự, còn % khớp chuỗi có độ dài bất kỳ, kể cả chuỗi rỗng.', 'de'],
                                ['Mệnh đề nào dùng để sắp xếp kết quả truy vấn?', ['GROUP BY', 'WHERE', 'ORDER BY', 'LIMIT'], 2, 'ORDER BY sắp xếp kết quả; WHERE lọc hàng, GROUP BY gom nhóm, LIMIT giới hạn số hàng.', 'de'],
                                ['Nếu không ghi ASC hay DESC, ORDER BY sắp xếp theo chiều nào?', ['Tăng dần', 'Giảm dần', 'Ngẫu nhiên', 'Theo thứ tự thêm vào bảng'], 0, 'Chiều mặc định của ORDER BY là ASC, tức tăng dần.', 'trung_binh'],
                                ['Cách đúng để lọc các hàng có cột email chưa có giá trị là gì?', ['WHERE email = NULL', 'WHERE email IS NULL', 'WHERE email == NULL', 'WHERE NULL(email)'], 1, 'So sánh bằng dấu = với NULL không cho kết quả đúng; SQL dùng IS NULL để kiểm tra giá trị rỗng.', 'trung_binh'],
                                ['Thứ tự mệnh đề nào sau đây hợp lệ?', ['SELECT … WHERE … FROM …', 'SELECT … FROM … ORDER BY … WHERE …', 'SELECT … FROM … WHERE … ORDER BY … LIMIT …', 'FROM … SELECT … LIMIT …'], 2, 'Các mệnh đề phải viết theo thứ tự SELECT, FROM, WHERE, ORDER BY, LIMIT.', 'kho'],
                            ],
                        ],
                        [
                            'tieu_de' => 'Ghép bảng bằng JOIN',
                            'phut' => 25,
                            'noi_dung' => 'JOIN ghép các hàng của hai bảng dựa trên một điều kiện, thường là khóa ngoại bằng khóa chính. INNER JOIN chỉ giữ lại những cặp hàng khớp điều kiện ở cả hai bảng. LEFT JOIN giữ toàn bộ hàng của bảng bên trái; với hàng không có cặp tương ứng, các cột của bảng bên phải nhận giá trị NULL. Vì vậy LEFT JOIN kết hợp với điều kiện cột bên phải IS NULL giúp tìm bản ghi chưa có liên kết, chẳng hạn lớp học chưa có sinh viên nào. Điều kiện ghép viết sau từ khóa ON. Khi hai bảng có cột trùng tên, cần ghi tiền tố tên bảng hoặc bí danh, ví dụ sv.ten và l.ten. Nên tạo chỉ mục cho cột khóa ngoại để phép ghép chạy nhanh hơn trên bảng lớn.',
                            'tom_tat' => 'JOIN ghép hàng của hai bảng theo điều kiện viết sau ON, thường là khóa ngoại bằng khóa chính. INNER JOIN chỉ giữ cặp hàng khớp ở cả hai bảng. LEFT JOIN giữ mọi hàng của bảng trái, cột của bảng phải là NULL khi không khớp; kết hợp IS NULL để tìm bản ghi chưa có liên kết. Dùng bí danh khi cột trùng tên và tạo chỉ mục cho cột khóa ngoại.',
                        ],
                    ],
                ],
            ],
        ],
        [
            'slug' => 'demo-lap-trinh-php-can-ban',
            'danh_muc' => 'web',
            'giang_vien' => 'hien_co:0',
            'tieu_de' => 'Lập trình PHP căn bản',
            'cap_do' => 'co_ban',
            'mo_ta' => 'Làm quen cú pháp PHP: biến, kiểu dữ liệu, câu lệnh điều kiện, vòng lặp và hàm qua ví dụ ngắn.',
            'gioi_thieu' => [
                'PHP là ngôn ngữ chạy phía máy chủ, được dùng rộng rãi để xây dựng ứng dụng web, trong đó có framework Laravel.',
                'Khóa học đi từ biến và kiểu dữ liệu đến câu lệnh điều kiện, vòng lặp và cách viết hàm.',
                'Phù hợp với người mới bắt đầu đã biết HTML cơ bản.',
            ],
            'chuong' => [
                [
                    'tieu_de' => 'Cú pháp cơ bản',
                    'mo_ta' => 'Biến, điều kiện, vòng lặp và hàm.',
                    'bai' => [
                        [
                            'tieu_de' => 'Biến và kiểu dữ liệu',
                            'phut' => 20,
                            'noi_dung' => 'Mã PHP nằm giữa cặp thẻ <?php và ?>, mỗi câu lệnh kết thúc bằng dấu chấm phẩy. Biến trong PHP bắt đầu bằng ký hiệu $, ví dụ $ten = \'An\'; tên biến phân biệt chữ hoa và chữ thường. PHP là ngôn ngữ kiểu động: không cần khai báo kiểu trước, kiểu được xác định theo giá trị gán vào. Các kiểu thường gặp gồm int, float, string, bool, array và null. Chuỗi đặt trong nháy kép sẽ thay giá trị biến vào chuỗi, còn nháy đơn giữ nguyên ký tự. Toán tử dấu chấm dùng để nối chuỗi. Hàm var_dump() in ra cả kiểu và giá trị, rất hữu ích khi gỡ lỗi. Phép so sánh === kiểm tra đồng thời giá trị và kiểu, còn == chỉ so sánh giá trị sau khi chuyển kiểu.',
                            'tom_tat' => 'Mã PHP đặt trong cặp thẻ <?php và ?>, câu lệnh kết thúc bằng dấu chấm phẩy. Biến bắt đầu bằng $, phân biệt hoa thường, kiểu xác định theo giá trị gán. Kiểu cơ bản: int, float, string, bool, array, null. Nháy kép thay giá trị biến, nháy đơn giữ nguyên ký tự. Dấu chấm nối chuỗi. var_dump() in kiểu và giá trị. === so sánh cả giá trị lẫn kiểu, == chỉ so sánh giá trị.',
                            'de_thi' => [
                                ['Biến trong PHP bắt đầu bằng ký hiệu nào?', ['@', '#', '$', '&'], 2, 'Mọi biến trong PHP đều có tiền tố $, ví dụ $ten.', 'de'],
                                ['Toán tử nào dùng để nối hai chuỗi trong PHP?', ['+', '.', '&', ','], 1, 'PHP dùng dấu chấm để nối chuỗi; dấu + là phép cộng số học.', 'de'],
                                ['Biểu thức 5 === \'5\' cho kết quả gì?', ['true', 'false', '5', 'Báo lỗi cú pháp'], 1, '=== so sánh cả kiểu dữ liệu; 5 là int còn \'5\' là string nên kết quả là false.', 'trung_binh'],
                                ['Với $ten = \'An\', câu lệnh echo \'Chào $ten\'; in ra gì?', ['Chào An', 'Chào $ten', 'Chào', 'Báo lỗi'], 1, 'Chuỗi trong nháy đơn không thay giá trị biến nên in nguyên văn Chào $ten.', 'kho'],
                                ['Hàm nào in ra cả kiểu dữ liệu và giá trị của biến?', ['echo', 'print', 'var_dump()', 'strlen()'], 2, 'var_dump() hiển thị kiểu và giá trị; echo và print chỉ in giá trị, strlen() trả về độ dài chuỗi.', 'trung_binh'],
                            ],
                        ],
                        [
                            'tieu_de' => 'Câu lệnh điều kiện và vòng lặp',
                            'phut' => 25,
                            'noi_dung' => 'Câu lệnh if kiểm tra một điều kiện và chỉ chạy khối lệnh khi điều kiện đúng; có thể bổ sung elseif và else cho các trường hợp còn lại. Khi so sánh một biến với nhiều giá trị cố định, switch hoặc biểu thức match từ PHP 8 giúp mã gọn hơn; khác với switch, match so sánh chặt và trả về một giá trị. Vòng lặp for phù hợp khi biết trước số lần lặp, ví dụ for ($i = 0; $i < 10; $i++). Vòng lặp while lặp khi điều kiện còn đúng, còn do...while luôn chạy ít nhất một lần. foreach duyệt từng phần tử của mảng, có thể lấy cả khóa và giá trị. Lệnh break thoát khỏi vòng lặp, continue bỏ qua phần còn lại của lần lặp hiện tại.',
                            'tom_tat' => 'if, elseif, else rẽ nhánh theo điều kiện. switch và match (PHP 8) so sánh một giá trị với nhiều trường hợp; match so sánh chặt và trả về giá trị. for dùng khi biết số lần lặp, while lặp khi điều kiện còn đúng, do...while chạy ít nhất một lần, foreach duyệt mảng theo khóa và giá trị. break thoát vòng lặp, continue bỏ qua phần còn lại của lần lặp hiện tại.',
                        ],
                        [
                            'tieu_de' => 'Hàm và phạm vi biến',
                            'phut' => 25,
                            'noi_dung' => 'Hàm gom một đoạn xử lý thành khối có tên để dùng lại. Khai báo bằng từ khóa function, ví dụ function tong($a, $b) { return $a + $b; }. Tham số có thể có giá trị mặc định và khai báo kiểu như int $a; kiểu trả về đặt sau dấu hai chấm. Lệnh return kết thúc hàm và trả về giá trị; hàm không có return sẽ trả về null. Biến khai báo trong hàm là biến cục bộ, hàm không đọc được biến bên ngoài nếu không truyền vào qua tham số. Mặc định tham số được truyền theo giá trị, nên thay đổi bên trong hàm không ảnh hưởng biến gốc; thêm dấu & trước tham số để truyền theo tham chiếu. Hàm ẩn danh và arrow function fn() hữu ích khi làm việc với array_map.',
                            'tom_tat' => 'Hàm khai báo bằng function, nhận tham số có thể có giá trị mặc định và khai báo kiểu, trả kết quả bằng return; không có return thì hàm trả về null. Biến trong hàm là biến cục bộ. Tham số mặc định truyền theo giá trị; thêm & để truyền theo tham chiếu. Hàm ẩn danh và arrow function fn() thường dùng cùng array_map để xử lý từng phần tử mảng.',
                        ],
                    ],
                ],
            ],
        ],

        /* ---------------- Các Môn Học Đại Cương ---------------- */
        [
            'slug' => 'demo-toan-roi-rac-nhap-mon',
            'danh_muc' => 'dai_cuong',
            'giang_vien' => 'hien_co:1',
            'tieu_de' => 'Toán rời rạc nhập môn',
            'cap_do' => 'trung_binh',
            'mo_ta' => 'Mệnh đề logic, tập hợp và quan hệ: nền tảng toán học cho người học công nghệ thông tin.',
            'gioi_thieu' => [
                'Toán rời rạc nghiên cứu các đối tượng đếm được và là nền tảng của thuật toán, cơ sở dữ liệu và lập trình.',
                'Khóa học trình bày logic mệnh đề, tập hợp và quan hệ hai ngôi với ví dụ gần gũi.',
                'Mỗi bài có phần tóm tắt giúp bạn ôn nhanh trước khi làm đề luyện tập.',
            ],
            'chuong' => [
                [
                    'tieu_de' => 'Logic và tập hợp',
                    'mo_ta' => 'Mệnh đề, tập hợp và quan hệ hai ngôi.',
                    'bai' => [
                        [
                            'tieu_de' => 'Mệnh đề và các phép toán logic',
                            'phut' => 20,
                            'noi_dung' => 'Mệnh đề là một câu khẳng định có giá trị chân lý xác định, hoặc đúng hoặc sai. Câu hỏi, câu mệnh lệnh hay câu chứa biến chưa được gán giá trị không phải là mệnh đề. Từ các mệnh đề đơn, ta tạo mệnh đề phức bằng các phép toán: phủ định ¬p đảo giá trị của p; hội p ∧ q chỉ đúng khi cả hai cùng đúng; tuyển p ∨ q chỉ sai khi cả hai cùng sai. Phép kéo theo p → q chỉ sai trong đúng một trường hợp là p đúng và q sai. Phép tương đương p ↔ q đúng khi p và q cùng giá trị. Bảng chân trị liệt kê mọi tổ hợp giá trị của các mệnh đề đơn; với n mệnh đề đơn, bảng có 2^n dòng. Luật De Morgan cho biết ¬(p ∧ q) tương đương với ¬p ∨ ¬q.',
                            'tom_tat' => 'Mệnh đề là câu khẳng định có giá trị đúng hoặc sai; câu hỏi, câu mệnh lệnh không phải mệnh đề. Phủ định đảo giá trị; hội đúng khi cả hai đúng; tuyển sai khi cả hai sai; kéo theo p → q chỉ sai khi p đúng và q sai; tương đương đúng khi cùng giá trị. Bảng chân trị của n mệnh đề đơn có 2^n dòng. Luật De Morgan: ¬(p ∧ q) tương đương ¬p ∨ ¬q.',
                            'de_thi' => [
                                ['Câu nào sau đây là một mệnh đề?', ['Hôm nay trời có mưa không?', 'x + 1 = 3', 'Hà Nội là thủ đô của Việt Nam.', 'Hãy đóng cửa lại.'], 2, 'Đây là câu khẳng định có giá trị đúng. Câu hỏi, câu mệnh lệnh và câu chứa biến chưa gán giá trị không phải là mệnh đề.', 'de'],
                                ['Mệnh đề p → q sai khi nào?', ['p sai, q đúng', 'p đúng, q sai', 'p sai, q sai', 'p đúng, q đúng'], 1, 'Phép kéo theo chỉ sai trong đúng một trường hợp: giả thiết p đúng nhưng kết luận q sai.', 'trung_binh'],
                                ['Bảng chân trị của một biểu thức có 3 mệnh đề đơn có bao nhiêu dòng?', ['3', '6', '8', '9'], 2, 'Mỗi mệnh đề có 2 giá trị nên có 2^3 = 8 tổ hợp, tương ứng 8 dòng.', 'trung_binh'],
                                ['Theo luật De Morgan, ¬(p ∧ q) tương đương với biểu thức nào?', ['¬p ∧ ¬q', '¬p ∨ ¬q', 'p ∨ q', '¬p ∧ q'], 1, 'Phủ định của một phép hội là phép tuyển của các phủ định: ¬(p ∧ q) ≡ ¬p ∨ ¬q.', 'kho'],
                                ['Mệnh đề p ∨ q sai khi nào?', ['Khi ít nhất một mệnh đề đúng', 'Khi cả hai cùng sai', 'Khi p đúng', 'Khi cả hai cùng đúng'], 1, 'Phép tuyển chỉ sai khi cả p và q đều sai; chỉ cần một mệnh đề đúng là p ∨ q đúng.', 'de'],
                            ],
                        ],
                        [
                            'tieu_de' => 'Tập hợp và các phép toán trên tập hợp',
                            'phut' => 20,
                            'noi_dung' => 'Tập hợp là một bộ sưu tập các phần tử phân biệt, thứ tự liệt kê không quan trọng. Có thể mô tả tập hợp bằng cách liệt kê, ví dụ A = {1, 2, 3}, hoặc bằng cách nêu tính chất đặc trưng của các phần tử. Tập rỗng ∅ không có phần tử nào và là tập con của mọi tập hợp. A là tập con của B khi mọi phần tử của A đều thuộc B. Hợp A ∪ B gồm các phần tử thuộc ít nhất một trong hai tập; giao A ∩ B gồm các phần tử thuộc cả hai; hiệu A \ B gồm các phần tử thuộc A nhưng không thuộc B. Lực lượng |A| là số phần tử của tập hữu hạn A. Một tập có n phần tử thì có 2^n tập con. Công thức bao hàm loại trừ: |A ∪ B| = |A| + |B| − |A ∩ B|.',
                            'tom_tat' => 'Tập hợp gồm các phần tử phân biệt, không quan tâm thứ tự, mô tả bằng liệt kê hoặc tính chất đặc trưng. Tập rỗng là tập con của mọi tập. A là tập con của B khi mọi phần tử của A thuộc B. Hợp lấy phần tử thuộc ít nhất một tập, giao lấy phần tử chung, hiệu A \ B lấy phần tử chỉ thuộc A. Tập n phần tử có 2^n tập con. |A ∪ B| = |A| + |B| − |A ∩ B|.',
                        ],
                        [
                            'tieu_de' => 'Quan hệ hai ngôi',
                            'phut' => 25,
                            'noi_dung' => 'Quan hệ hai ngôi R trên tập A là một tập con của tích Descartes A × A, tức là tập các cặp có thứ tự (a, b). Ta viết a R b khi cặp (a, b) thuộc R. Quan hệ có tính phản xạ nếu mọi phần tử đều quan hệ với chính nó; đối xứng nếu a R b kéo theo b R a; bắc cầu nếu a R b và b R c kéo theo a R c; phản đối xứng nếu a R b và b R a thì a = b. Quan hệ vừa phản xạ, vừa đối xứng, vừa bắc cầu gọi là quan hệ tương đương; nó chia tập A thành các lớp tương đương rời nhau. Quan hệ phản xạ, phản đối xứng và bắc cầu gọi là quan hệ thứ tự, ví dụ quan hệ nhỏ hơn hoặc bằng trên tập số nguyên.',
                            'tom_tat' => 'Quan hệ hai ngôi trên A là tập con của A × A. Phản xạ: a R a với mọi a. Đối xứng: a R b thì b R a. Bắc cầu: a R b và b R c thì a R c. Phản đối xứng: a R b và b R a thì a = b. Quan hệ tương đương gồm phản xạ, đối xứng, bắc cầu, chia tập thành các lớp rời nhau; quan hệ thứ tự gồm phản xạ, phản đối xứng, bắc cầu, ví dụ quan hệ nhỏ hơn hoặc bằng.',
                        ],
                    ],
                ],
            ],
        ],
        [
            'slug' => 'demo-tieng-anh-giao-tiep-cong-so',
            'danh_muc' => 'dai_cuong',
            'giang_vien' => 'ha',
            'tieu_de' => 'Tiếng Anh giao tiếp công sở',
            'cap_do' => 'co_ban',
            'mo_ta' => 'Mẫu câu tiếng Anh cho email công việc, cuộc họp và cuộc gọi điện thoại thường gặp nơi công sở.',
            'gioi_thieu' => [
                'Khóa học tập trung vào các tình huống tiếng Anh hằng ngày ở văn phòng: viết email, tham gia cuộc họp và trao đổi qua điện thoại.',
                'Mỗi bài giới thiệu mẫu câu, cách dùng lịch sự và những lỗi người học hay mắc phải.',
                'Người học cần vốn tiếng Anh căn bản để theo kịp các ví dụ.',
            ],
            'chuong' => [
                [
                    'tieu_de' => 'Giao tiếp bằng văn bản',
                    'mo_ta' => 'Viết email công việc.',
                    'bai' => [
                        [
                            'tieu_de' => 'Viết email công việc',
                            'phut' => 20,
                            'noi_dung' => 'Một email công việc thường gồm dòng tiêu đề, lời chào, nội dung chính, lời kết và chữ ký. Dòng tiêu đề nên ngắn và nêu rõ mục đích, ví dụ Meeting request: Q3 budget review. Lời chào trang trọng dùng Dear Mr. Nam hoặc Dear Ms. Lan; khi chưa biết tên người nhận có thể viết Dear Sir or Madam. Câu mở đầu nêu lý do viết, chẳng hạn I am writing to confirm our meeting on Friday. Khi gửi kèm tệp, dùng Please find attached the report. Nội dung nên chia thành đoạn ngắn, mỗi đoạn một ý. Lời kết lịch sự như I look forward to hearing from you, sau đó là Best regards hoặc Kind regards cùng họ tên. Tránh viết toàn chữ in hoa vì người đọc dễ hiểu là bạn đang quát.',
                            'tom_tat' => 'Email công việc gồm tiêu đề, lời chào, nội dung, lời kết và chữ ký. Tiêu đề ngắn, nêu rõ mục đích. Chào: Dear Mr. hoặc Ms. kèm tên; chưa biết tên thì dùng Dear Sir or Madam. Mở đầu: I am writing to... Gửi tệp: Please find attached... Kết: I look forward to hearing from you, rồi Best regards. Chia đoạn ngắn, tránh viết toàn chữ in hoa.',
                        ],
                    ],
                ],
                [
                    'tieu_de' => 'Giao tiếp trực tiếp',
                    'mo_ta' => 'Cuộc họp và cuộc gọi điện thoại.',
                    'bai' => [
                        [
                            'tieu_de' => 'Tham gia cuộc họp',
                            'phut' => 20,
                            'noi_dung' => 'Trong cuộc họp, người chủ trì thường mở đầu bằng Let\'s get started hoặc The purpose of today\'s meeting is to... Khi muốn phát biểu, bạn có thể nói Could I add something here? hoặc If I may, I\'d like to point out that... Để đồng ý, dùng I agree with you hoặc That\'s a good point; để phản đối một cách lịch sự, dùng I see your point, but... hoặc I\'m not sure I agree. Khi chưa nghe rõ, hãy hỏi Could you repeat that, please? hoặc Sorry, could you clarify what you mean? Cuối cuộc họp, người chủ trì tóm tắt bằng To sum up... và phân công việc, ví dụ Lan will send the report by Monday. Việc ghi biên bản cuộc họp trong tiếng Anh gọi là taking minutes.',
                            'tom_tat' => 'Mở đầu cuộc họp: Let\'s get started; The purpose of today\'s meeting is... Xin phát biểu: Could I add something here? Đồng ý: I agree with you, That\'s a good point. Phản đối lịch sự: I see your point, but... Hỏi lại khi chưa rõ: Could you repeat that, please? Tóm tắt cuối buổi: To sum up... Ghi biên bản cuộc họp gọi là taking minutes.',
                        ],
                        [
                            'tieu_de' => 'Gọi điện thoại công việc',
                            'phut' => 20,
                            'noi_dung' => 'Khi nhận cuộc gọi công việc, hãy chào và nêu tên công ty kèm tên mình, ví dụ Good morning, ABC Company, Lan speaking. Người gọi giới thiệu bản thân bằng This is Nam from XYZ, không nói I am Nam như khi gặp trực tiếp. Muốn gặp ai đó, dùng Could I speak to Mr. Minh, please? Nếu người đó vắng mặt, người nghe có thể nói I\'m afraid he\'s not available at the moment. Would you like to leave a message? Để nhờ đối phương chờ máy, dùng Could you hold on a moment, please? Khi đường truyền kém, nói Sorry, the line is bad. Could you speak up a little? Trước khi kết thúc, nên nhắc lại thông tin quan trọng như ngày giờ hoặc số điện thoại để tránh nhầm lẫn.',
                            'tom_tat' => 'Nhận cuộc gọi: chào, nêu tên công ty và tên mình, ví dụ Lan speaking. Giới thiệu qua điện thoại: This is Nam from... Xin gặp ai đó: Could I speak to..., please? Người cần gặp vắng mặt: I\'m afraid he\'s not available. Would you like to leave a message? Nhờ chờ máy: Could you hold on a moment? Đường truyền kém: Could you speak up a little? Nhắc lại thông tin quan trọng trước khi kết thúc.',
                        ],
                    ],
                ],
            ],
        ],

        /* ---------------- Kỹ năng mềm ---------------- */
        [
            'slug' => 'demo-giao-tiep-va-thuyet-trinh',
            'danh_muc' => 'ky_nang',
            'giang_vien' => 'ha',
            'tieu_de' => 'Giao tiếp và thuyết trình',
            'cap_do' => 'co_ban',
            'mo_ta' => 'Lắng nghe chủ động, xây dựng bố cục bài nói và trả lời câu hỏi trước đám đông một cách rõ ràng.',
            'gioi_thieu' => [
                'Giao tiếp tốt giúp bạn làm việc nhóm hiệu quả và trình bày ý tưởng thuyết phục hơn.',
                'Khóa học hướng dẫn kỹ năng lắng nghe chủ động, cách xây dựng bố cục bài thuyết trình và xử lý phần hỏi đáp.',
                'Các bài học kèm ví dụ từ môi trường học đường và công sở.',
            ],
            'chuong' => [
                [
                    'tieu_de' => 'Nghe và nói',
                    'mo_ta' => 'Từ lắng nghe đến trình bày trước đám đông.',
                    'bai' => [
                        [
                            'tieu_de' => 'Lắng nghe chủ động',
                            'phut' => 15,
                            'noi_dung' => 'Lắng nghe chủ động là tập trung hoàn toàn vào người nói để hiểu đúng cả nội dung lẫn cảm xúc của họ. Người nghe chủ động giữ giao tiếp bằng mắt, gật đầu ghi nhận và không làm việc riêng. Kỹ thuật quan trọng là diễn giải lại: nhắc lại ý chính bằng lời của mình, ví dụ ý bạn là dự án cần thêm một tuần, đúng không, để kiểm tra mình đã hiểu đúng. Đặt câu hỏi mở bắt đầu bằng như thế nào hoặc vì sao giúp người nói chia sẻ thêm, trong khi câu hỏi đóng thường chỉ nhận câu trả lời có hoặc không. Tránh ngắt lời và tránh vội đưa ra lời khuyên khi người nói chưa trình bày xong. Cuối cuộc trao đổi, hãy tóm tắt lại các điểm hai bên đã thống nhất.',
                            'tom_tat' => 'Lắng nghe chủ động là tập trung hiểu cả nội dung lẫn cảm xúc người nói: giữ giao tiếp bằng mắt, gật đầu, không làm việc riêng. Diễn giải lại ý chính bằng lời của mình để kiểm tra mức hiểu. Câu hỏi mở như thế nào, vì sao khuyến khích chia sẻ; câu hỏi đóng chỉ nhận có hoặc không. Không ngắt lời, không vội khuyên; cuối buổi tóm tắt các điểm đã thống nhất.',
                            'de_thi' => [
                                ['Diễn giải lại trong lắng nghe chủ động nghĩa là gì?', ['Lặp lại nguyên văn từng câu của người nói', 'Nhắc lại ý chính bằng lời của mình để kiểm tra mức hiểu', 'Đưa ra lời khuyên ngay khi người nói dừng lại', 'Chuyển sang chủ đề khác cho đỡ căng thẳng'], 1, 'Diễn giải lại là nói lại ý chính theo cách hiểu của mình để người nói xác nhận hoặc điều chỉnh.', 'de'],
                                ['Câu hỏi nào là câu hỏi mở?', ['Bạn đã gửi báo cáo chưa?', 'Bạn có đồng ý không?', 'Vì sao bạn chọn phương án này?', 'Cuộc họp bắt đầu lúc 9 giờ phải không?'], 2, 'Câu hỏi mở bắt đầu bằng vì sao, như thế nào… và mời người nói giải thích thay vì chỉ trả lời có hoặc không.', 'trung_binh'],
                                ['Hành vi nào làm giảm hiệu quả lắng nghe?', ['Giữ giao tiếp bằng mắt', 'Gật đầu ghi nhận', 'Ngắt lời để nói ý của mình', 'Tóm tắt lại điểm đã thống nhất'], 2, 'Ngắt lời khiến người nói không trình bày trọn ý và cho thấy người nghe không tập trung.', 'de'],
                                ['Câu hỏi đóng thường nhận được kiểu câu trả lời nào?', ['Có hoặc không', 'Một câu chuyện dài', 'Danh sách nhiều ý tưởng', 'Một phân tích chi tiết'], 0, 'Câu hỏi đóng giới hạn câu trả lời trong vài lựa chọn ngắn, thường là có hoặc không.', 'de'],
                                ['Cuối cuộc trao đổi, người nghe chủ động nên làm gì?', ['Rời đi ngay', 'Tóm tắt lại các điểm đã thống nhất', 'Đổi sang chủ đề khác', 'Giữ im lặng'], 1, 'Tóm tắt giúp hai bên chắc chắn đã hiểu giống nhau trước khi kết thúc.', 'trung_binh'],
                            ],
                        ],
                        [
                            'tieu_de' => 'Cấu trúc một bài thuyết trình',
                            'phut' => 20,
                            'noi_dung' => 'Một bài thuyết trình rõ ràng thường có ba phần: mở đầu, thân bài và kết luận. Phần mở đầu cần thu hút sự chú ý bằng một câu hỏi, một số liệu hoặc một tình huống, sau đó nêu mục tiêu và lộ trình của bài nói. Thân bài nên giới hạn ở ba đến bốn ý chính, mỗi ý có ví dụ hoặc dẫn chứng đi kèm và được sắp xếp theo trình tự logic như thời gian hoặc nguyên nhân dẫn tới kết quả. Trang trình chiếu chỉ nên chứa từ khóa và hình minh họa, không chép nguyên văn lời nói. Phần kết luận nhắc lại thông điệp chính và đưa ra lời kêu gọi hành động cụ thể. Hãy tập nói trước nhiều lần và canh thời gian để không vượt quá thời lượng cho phép.',
                            'tom_tat' => 'Bài thuyết trình gồm mở đầu, thân bài và kết luận. Mở đầu thu hút chú ý bằng câu hỏi, số liệu hoặc tình huống, rồi nêu mục tiêu và lộ trình. Thân bài có ba đến bốn ý chính kèm dẫn chứng, sắp xếp theo trình tự logic. Trang chiếu chỉ ghi từ khóa và hình. Kết luận nhắc thông điệp chính và kêu gọi hành động. Tập nói trước và canh thời gian.',
                        ],
                        [
                            'tieu_de' => 'Trả lời câu hỏi từ khán giả',
                            'phut' => 15,
                            'noi_dung' => 'Phần hỏi đáp cho thấy bạn thật sự hiểu chủ đề. Hãy dự đoán trước các câu hỏi có thể gặp và chuẩn bị câu trả lời ngắn. Khi nhận câu hỏi, lắng nghe đến hết, cảm ơn người hỏi và nhắc lại câu hỏi để cả khán phòng cùng nghe rõ. Trả lời thẳng vào trọng tâm trong khoảng một phút, sau đó kiểm tra xem người hỏi đã hài lòng chưa. Nếu không biết câu trả lời, hãy thừa nhận và hẹn gửi thông tin sau thay vì đoán. Với câu hỏi mang tính phản bác, giữ thái độ bình tĩnh, ghi nhận quan điểm khác rồi trình bày lập luận của mình bằng dữ liệu. Nếu thời gian có hạn, mời người hỏi trao đổi tiếp sau buổi thuyết trình.',
                            'tom_tat' => 'Chuẩn bị trước các câu hỏi dễ gặp. Khi nhận câu hỏi: nghe hết, cảm ơn và nhắc lại câu hỏi cho cả phòng nghe. Trả lời ngắn, đúng trọng tâm rồi hỏi lại người hỏi đã hài lòng chưa. Không biết thì thừa nhận và hẹn gửi thông tin sau. Với câu hỏi phản bác: bình tĩnh, ghi nhận, lập luận bằng dữ liệu. Hết thời gian thì hẹn trao đổi tiếp sau buổi nói.',
                        ],
                    ],
                ],
            ],
        ],
        [
            'slug' => 'demo-quan-ly-thoi-gian-hieu-qua',
            'danh_muc' => 'ky_nang',
            'giang_vien' => 'hien_co:1',
            'tieu_de' => 'Quản lý thời gian hiệu quả',
            'cap_do' => 'co_ban',
            'mo_ta' => 'Phân loại công việc theo ma trận Eisenhower, làm việc theo Pomodoro và lập kế hoạch tuần thực tế.',
            'gioi_thieu' => [
                'Khóa học giúp bạn sắp xếp công việc theo mức độ ưu tiên thay vì chạy theo việc gấp trước mắt.',
                'Bạn sẽ áp dụng ma trận Eisenhower, kỹ thuật Pomodoro và cách lập kế hoạch cho một tuần.',
                'Nội dung phù hợp với sinh viên và người mới đi làm.',
            ],
            'chuong' => [
                [
                    'tieu_de' => 'Ưu tiên và tập trung',
                    'mo_ta' => 'Ba công cụ sắp xếp thời gian.',
                    'bai' => [
                        [
                            'tieu_de' => 'Ma trận Eisenhower',
                            'phut' => 15,
                            'noi_dung' => 'Ma trận Eisenhower chia công việc theo hai tiêu chí là quan trọng và khẩn cấp, tạo thành bốn ô. Ô thứ nhất gồm việc vừa quan trọng vừa khẩn cấp, như nộp bài có hạn chót trong hôm nay; cần làm ngay. Ô thứ hai gồm việc quan trọng nhưng không khẩn cấp, như ôn tập dài hạn hay rèn luyện sức khỏe; cần lên lịch để làm. Đây là ô nên dành nhiều thời gian nhất, vì làm tốt ô này giúp giảm số việc rơi vào tình trạng gấp. Ô thứ ba gồm việc khẩn cấp nhưng không quan trọng, như phần lớn tin nhắn và cuộc gọi đột xuất; nên giao lại hoặc xử lý thật nhanh. Ô thứ tư gồm việc không quan trọng và không khẩn cấp, như lướt mạng xã hội không mục đích; nên loại bỏ.',
                            'tom_tat' => 'Ma trận Eisenhower xếp việc theo hai tiêu chí quan trọng và khẩn cấp. Ô một, quan trọng và khẩn cấp: làm ngay. Ô hai, quan trọng nhưng không khẩn cấp: lên lịch, nên dành nhiều thời gian nhất để giảm việc gấp về sau. Ô ba, khẩn cấp nhưng không quan trọng: giao lại hoặc xử lý nhanh. Ô bốn, không quan trọng và không khẩn cấp: loại bỏ.',
                            'de_thi' => [
                                ['Việc quan trọng nhưng không khẩn cấp nên được xử lý thế nào?', ['Làm ngay lập tức', 'Lên lịch để thực hiện', 'Giao cho người khác', 'Loại bỏ'], 1, 'Việc quan trọng nhưng chưa gấp cần được đưa vào lịch để không bị trì hoãn.', 'de'],
                                ['Theo ma trận Eisenhower, nên dành nhiều thời gian nhất cho ô nào?', ['Quan trọng và khẩn cấp', 'Quan trọng nhưng không khẩn cấp', 'Khẩn cấp nhưng không quan trọng', 'Không quan trọng, không khẩn cấp'], 1, 'Đầu tư vào việc quan trọng chưa gấp giúp giảm số việc trở thành khẩn cấp về sau.', 'trung_binh'],
                                ['Nộp bài có hạn chót trong hôm nay thuộc ô nào?', ['Quan trọng và khẩn cấp', 'Quan trọng nhưng không khẩn cấp', 'Khẩn cấp nhưng không quan trọng', 'Không quan trọng, không khẩn cấp'], 0, 'Bài nộp ảnh hưởng trực tiếp tới kết quả học tập và đã sát hạn nên vừa quan trọng vừa khẩn cấp.', 'de'],
                                ['Cách xử lý phù hợp với việc khẩn cấp nhưng không quan trọng là gì?', ['Dành cả buổi sáng để làm', 'Giao lại hoặc xử lý nhanh', 'Lên lịch cho tháng sau', 'Bỏ qua trong mọi trường hợp'], 1, 'Những việc này cần phản hồi sớm nhưng ít giá trị, nên xử lý gọn hoặc nhờ người khác.', 'trung_binh'],
                                ['Ma trận Eisenhower phân loại công việc theo hai tiêu chí nào?', ['Dễ và khó', 'Quan trọng và khẩn cấp', 'Ngắn và dài', 'Cá nhân và tập thể'], 1, 'Hai trục của ma trận là mức độ quan trọng và mức độ khẩn cấp.', 'de'],
                            ],
                        ],
                        [
                            'tieu_de' => 'Kỹ thuật Pomodoro',
                            'phut' => 15,
                            'noi_dung' => 'Kỹ thuật Pomodoro do Francesco Cirillo phát triển vào cuối thập niên 1980. Cách làm cơ bản: chọn một việc, đặt đồng hồ 25 phút và tập trung làm duy nhất việc đó cho tới khi chuông reo. Mỗi khoảng 25 phút như vậy gọi là một pomodoro. Sau mỗi pomodoro, nghỉ ngắn khoảng 5 phút; sau bốn pomodoro, nghỉ dài từ 15 đến 30 phút. Nếu bị gián đoạn bởi một việc khác, hãy ghi nhanh việc đó lại để xử lý sau rồi quay về việc đang làm. Chia công việc lớn thành các phần vừa một pomodoro giúp dễ bắt đầu và dễ ước lượng thời gian. Đếm số pomodoro đã hoàn thành mỗi ngày cũng là cách đơn giản để theo dõi năng suất và điều chỉnh kế hoạch.',
                            'tom_tat' => 'Pomodoro do Francesco Cirillo phát triển cuối thập niên 1980: tập trung vào một việc trong 25 phút, gọi là một pomodoro, sau đó nghỉ ngắn 5 phút; sau bốn pomodoro thì nghỉ dài 15 đến 30 phút. Khi bị gián đoạn, ghi việc phát sinh lại để xử lý sau. Chia việc lớn thành các phần vừa một pomodoro. Đếm số pomodoro hoàn thành để theo dõi năng suất.',
                        ],
                        [
                            'tieu_de' => 'Lập kế hoạch tuần',
                            'phut' => 20,
                            'noi_dung' => 'Lập kế hoạch tuần giúp bạn nhìn thấy toàn bộ khối lượng công việc trước khi bắt đầu. Cuối tuần, hãy dành khoảng 30 phút xem lại tuần cũ: việc nào đã xong, việc nào bị trì hoãn và vì sao. Tiếp theo, chọn ba đến năm mục tiêu chính cho tuần mới, ưu tiên các việc quan trọng nhưng chưa khẩn cấp. Ghi các mốc cố định như giờ học, giờ làm, lịch họp vào lịch trước, sau đó xếp các khối thời gian tập trung cho mục tiêu chính. Mỗi ngày nên chừa khoảng trống dự phòng cho việc phát sinh. Mục tiêu nên cụ thể và đo được, ví dụ hoàn thành chương 2 của báo cáo thay vì làm báo cáo. Cuối mỗi ngày, cập nhật tiến độ và dời những việc chưa xong sang ngày khác.',
                            'tom_tat' => 'Cuối tuần dành khoảng 30 phút xem lại tuần cũ. Chọn ba đến năm mục tiêu chính, ưu tiên việc quan trọng chưa khẩn cấp. Ghi các mốc cố định vào lịch trước, rồi xếp khối thời gian tập trung cho mục tiêu. Chừa khoảng trống cho việc phát sinh. Mục tiêu phải cụ thể, đo được. Cuối ngày cập nhật tiến độ và dời việc chưa xong sang ngày khác.',
                        ],
                    ],
                ],
            ],
        ],
        [
            'slug' => 'demo-lam-viec-nhom-hieu-qua',
            'danh_muc' => 'ky_nang',
            'giang_vien' => 'hien_co:0',
            'tieu_de' => 'Làm việc nhóm hiệu quả',
            'cap_do' => 'trung_binh',
            'mo_ta' => 'Hiểu các giai đoạn phát triển của nhóm, phân vai rõ ràng và giải quyết bất đồng để dự án về đích.',
            'gioi_thieu' => [
                'Phần lớn bài tập lớn và dự án đều cần nhiều người cùng làm.',
                'Khóa học trình bày các giai đoạn phát triển của nhóm, cách phân công vai trò và cách xử lý bất đồng.',
                'Bạn có thể áp dụng ngay cho đồ án môn học hoặc dự án ở nơi làm việc.',
            ],
            'chuong' => [
                [
                    'tieu_de' => 'Vận hành một nhóm',
                    'mo_ta' => 'Từ lúc thành lập tới khi hoàn thành dự án.',
                    'bai' => [
                        [
                            'tieu_de' => 'Các giai đoạn phát triển của nhóm',
                            'phut' => 20,
                            'noi_dung' => 'Mô hình của Bruce Tuckman công bố năm 1965 mô tả bốn giai đoạn phát triển của một nhóm: hình thành, bão tố, chuẩn hóa và hoạt động; năm 1977 mô hình được bổ sung giai đoạn thứ năm là kết thúc. Ở giai đoạn hình thành, các thành viên còn dè dặt và phụ thuộc nhiều vào trưởng nhóm. Giai đoạn bão tố xuất hiện bất đồng về cách làm và vai trò; đây là điều bình thường và cần được xử lý thẳng thắn. Khi sang giai đoạn chuẩn hóa, nhóm thống nhất được quy tắc làm việc và tin tưởng nhau hơn. Ở giai đoạn hoạt động, nhóm tự vận hành và tập trung vào kết quả. Giai đoạn kết thúc là lúc tổng kết và rút kinh nghiệm khi dự án đã hoàn thành.',
                            'tom_tat' => 'Mô hình Tuckman năm 1965 gồm bốn giai đoạn: hình thành, thành viên dè dặt và phụ thuộc trưởng nhóm; bão tố, bất đồng về cách làm và vai trò, cần xử lý thẳng thắn; chuẩn hóa, thống nhất quy tắc và tin tưởng nhau; hoạt động, nhóm tự vận hành và tập trung vào kết quả. Năm 1977 bổ sung giai đoạn kết thúc để tổng kết và rút kinh nghiệm.',
                        ],
                        [
                            'tieu_de' => 'Phân công vai trò và trách nhiệm',
                            'phut' => 15,
                            'noi_dung' => 'Phân công rõ ràng giúp tránh tình trạng việc bị bỏ sót hoặc hai người cùng làm một phần. Trước tiên, chia dự án thành các đầu việc cụ thể có kết quả đầu ra và hạn hoàn thành. Mỗi đầu việc chỉ nên có một người chịu trách nhiệm chính, dù nhiều người cùng tham gia. Bảng RACI là công cụ phổ biến: với mỗi việc, xác định người thực hiện (Responsible), người chịu trách nhiệm cuối cùng (Accountable), người được hỏi ý kiến (Consulted) và người được thông báo (Informed). Nên phân việc dựa trên thế mạnh của từng người, nhưng cũng tạo cơ hội để thành viên học kỹ năng mới. Ghi bảng phân công vào một nơi chung mà cả nhóm cùng xem được và cập nhật khi có thay đổi.',
                            'tom_tat' => 'Chia dự án thành đầu việc có kết quả đầu ra và hạn hoàn thành cụ thể; mỗi việc có đúng một người chịu trách nhiệm chính. Bảng RACI xác định người thực hiện, người chịu trách nhiệm cuối cùng, người được hỏi ý kiến và người được thông báo. Phân việc theo thế mạnh, kết hợp tạo cơ hội học hỏi. Ghi bảng phân công ở nơi chung và cập nhật khi thay đổi.',
                        ],
                        [
                            'tieu_de' => 'Giải quyết bất đồng trong nhóm',
                            'phut' => 20,
                            'noi_dung' => 'Bất đồng trong nhóm không xấu nếu được xử lý đúng cách, vì nó giúp nhóm xem xét nhiều phương án hơn. Nguyên tắc đầu tiên là tách vấn đề khỏi con người: bàn về giải pháp, không công kích cá nhân. Hãy để mỗi bên trình bày quan điểm mà không bị ngắt lời, sau đó tìm điểm chung về mục tiêu của dự án. Khi phải chọn giữa các phương án, đưa ra tiêu chí đánh giá chung như chi phí, thời gian và chất lượng rồi so sánh dựa trên dữ liệu. Nếu vẫn chưa thống nhất, nhóm có thể biểu quyết hoặc nhờ giảng viên hướng dẫn góp ý. Sau khi đã chốt, mọi thành viên cùng thực hiện quyết định chung, kể cả người có ý kiến khác lúc đầu.',
                            'tom_tat' => 'Bất đồng giúp nhóm xem xét nhiều phương án nếu được xử lý đúng. Tách vấn đề khỏi con người, không công kích cá nhân. Để mỗi bên trình bày trọn vẹn, rồi tìm điểm chung về mục tiêu. So sánh phương án bằng tiêu chí chung như chi phí, thời gian, chất lượng và dựa trên dữ liệu. Chưa thống nhất thì biểu quyết hoặc nhờ người hướng dẫn. Đã chốt thì cả nhóm cùng thực hiện.',
                        ],
                    ],
                ],
            ],
        ],

        /* ---------------- Kinh tế – Quản trị ---------------- */
        [
            'slug' => 'demo-nguyen-ly-kinh-te-vi-mo',
            'danh_muc' => 'kinh_te',
            'giang_vien' => 'bao',
            'tieu_de' => 'Nguyên lý kinh tế vi mô',
            'cap_do' => 'trung_binh',
            'mo_ta' => 'Cung, cầu, giá cân bằng và độ co giãn: các khái niệm nền tảng để hiểu cách thị trường vận hành.',
            'gioi_thieu' => [
                'Kinh tế vi mô nghiên cứu hành vi của người tiêu dùng, doanh nghiệp và cách thị trường xác định giá cả.',
                'Khóa học đi qua quy luật cung cầu, trạng thái cân bằng và độ co giãn của cầu theo giá.',
                'Các ví dụ được lấy từ những thị trường hàng hóa quen thuộc trong đời sống.',
            ],
            'chuong' => [
                [
                    'tieu_de' => 'Cung và cầu',
                    'mo_ta' => 'Hai lực cơ bản của thị trường.',
                    'bai' => [
                        [
                            'tieu_de' => 'Quy luật cung và cầu',
                            'phut' => 20,
                            'noi_dung' => 'Cầu là lượng hàng hóa mà người mua sẵn lòng và có khả năng mua ở mỗi mức giá trong một khoảng thời gian nhất định. Quy luật cầu cho biết khi các yếu tố khác không đổi, giá tăng thì lượng cầu giảm; vì vậy đường cầu dốc xuống. Cung là lượng hàng hóa mà người bán sẵn lòng bán ở mỗi mức giá. Quy luật cung cho biết giá tăng thì lượng cung tăng, nên đường cung dốc lên. Cần phân biệt hai hiện tượng: thay đổi giá của chính hàng hóa làm di chuyển dọc theo đường cầu, còn thay đổi thu nhập, thị hiếu hay giá của hàng hóa liên quan làm dịch chuyển cả đường cầu. Tương tự, chi phí sản xuất hay công nghệ thay đổi sẽ làm dịch chuyển đường cung.',
                            'tom_tat' => 'Cầu là lượng người mua sẵn lòng và có khả năng mua ở mỗi mức giá; giá tăng thì lượng cầu giảm nên đường cầu dốc xuống. Cung là lượng người bán sẵn lòng bán; giá tăng thì lượng cung tăng nên đường cung dốc lên. Giá của chính hàng hóa thay đổi gây di chuyển dọc đường; thu nhập, thị hiếu, giá hàng liên quan làm dịch chuyển đường cầu; chi phí, công nghệ làm dịch chuyển đường cung.',
                            'de_thi' => [
                                ['Theo quy luật cầu, khi giá một hàng hóa tăng và các yếu tố khác không đổi thì điều gì xảy ra?', ['Lượng cầu tăng', 'Lượng cầu giảm', 'Lượng cầu không đổi', 'Đường cầu dịch sang phải'], 1, 'Giá và lượng cầu biến động ngược chiều, nên giá tăng làm lượng cầu giảm.', 'de'],
                                ['Đường cung thông thường có hình dạng nào?', ['Dốc xuống', 'Nằm ngang', 'Dốc lên', 'Thẳng đứng'], 2, 'Giá càng cao thì người bán càng muốn bán nhiều hơn, nên đường cung dốc lên.', 'de'],
                                ['Yếu tố nào làm dịch chuyển đường cầu của một hàng hóa?', ['Giá của chính hàng hóa đó', 'Thu nhập của người tiêu dùng', 'Lượng cung của hàng hóa', 'Chi phí sản xuất'], 1, 'Thu nhập là yếu tố ngoài giá nên làm dịch chuyển cả đường cầu; giá của chính hàng hóa chỉ gây di chuyển dọc đường.', 'trung_binh'],
                                ['Giá của chính hàng hóa thay đổi gây ra hiện tượng gì trên đồ thị cầu?', ['Dịch chuyển đường cầu', 'Di chuyển dọc theo đường cầu', 'Đường cầu trở nên thẳng đứng', 'Không ảnh hưởng gì'], 1, 'Khi chỉ giá của hàng hóa thay đổi, ta chuyển sang một điểm khác trên cùng đường cầu.', 'trung_binh'],
                                ['Công nghệ sản xuất được cải tiến làm chi phí giảm sẽ tác động thế nào?', ['Đường cung dịch sang phải', 'Đường cung dịch sang trái', 'Đường cầu dịch sang trái', 'Lượng cầu giảm'], 0, 'Chi phí giảm khiến người bán sẵn lòng cung nhiều hơn ở mọi mức giá, đường cung dịch sang phải.', 'kho'],
                            ],
                        ],
                        [
                            'tieu_de' => 'Giá và lượng cân bằng',
                            'phut' => 20,
                            'noi_dung' => 'Giá cân bằng là mức giá tại đó lượng cầu bằng lượng cung; trên đồ thị, đó là giao điểm của đường cung và đường cầu. Khi giá cao hơn mức cân bằng, lượng cung vượt lượng cầu và thị trường dư thừa hàng hóa; người bán phải giảm giá để bán được hàng. Khi giá thấp hơn mức cân bằng, lượng cầu vượt lượng cung và thị trường thiếu hụt; người mua cạnh tranh với nhau làm giá tăng lên. Các lực này đẩy thị trường về trạng thái cân bằng. Nếu cầu tăng trong khi cung không đổi, cả giá và lượng cân bằng đều tăng. Nếu cung tăng trong khi cầu không đổi, giá cân bằng giảm còn lượng cân bằng tăng. Giá trần đặt thấp hơn giá cân bằng sẽ gây thiếu hụt kéo dài.',
                            'tom_tat' => 'Giá cân bằng là mức giá tại đó lượng cầu bằng lượng cung, là giao điểm hai đường. Giá cao hơn cân bằng gây dư thừa nên giá bị đẩy xuống; giá thấp hơn gây thiếu hụt nên giá bị đẩy lên. Cầu tăng khi cung không đổi: giá và lượng cân bằng cùng tăng. Cung tăng khi cầu không đổi: giá giảm, lượng tăng. Giá trần dưới mức cân bằng gây thiếu hụt kéo dài.',
                        ],
                    ],
                ],
                [
                    'tieu_de' => 'Độ co giãn',
                    'mo_ta' => 'Lượng cầu phản ứng với giá ra sao.',
                    'bai' => [
                        [
                            'tieu_de' => 'Độ co giãn của cầu theo giá',
                            'phut' => 25,
                            'noi_dung' => 'Độ co giãn của cầu theo giá đo mức phản ứng của lượng cầu khi giá thay đổi, tính bằng phần trăm thay đổi của lượng cầu chia cho phần trăm thay đổi của giá. Vì giá và lượng cầu biến động ngược chiều nên hệ số thường mang dấu âm, người ta hay xét giá trị tuyệt đối. Nếu giá trị tuyệt đối lớn hơn 1, cầu co giãn: lượng cầu thay đổi mạnh hơn giá, thường gặp ở hàng xa xỉ hoặc hàng có nhiều sản phẩm thay thế. Nếu nhỏ hơn 1, cầu kém co giãn, như xăng dầu hay thuốc chữa bệnh. Khi cầu co giãn, giảm giá làm tổng doanh thu tăng; khi cầu kém co giãn, tăng giá làm tổng doanh thu tăng. Thời gian càng dài, người mua càng dễ tìm hàng thay thế nên cầu càng co giãn.',
                            'tom_tat' => 'Độ co giãn của cầu theo giá bằng phần trăm thay đổi lượng cầu chia cho phần trăm thay đổi giá, thường xét giá trị tuyệt đối. Lớn hơn 1 là cầu co giãn, gặp ở hàng xa xỉ hoặc có nhiều hàng thay thế. Nhỏ hơn 1 là kém co giãn, như xăng dầu, thuốc. Cầu co giãn thì giảm giá làm tăng doanh thu; kém co giãn thì tăng giá làm tăng doanh thu. Thời gian càng dài cầu càng co giãn.',
                        ],
                    ],
                ],
            ],
        ],
        [
            'slug' => 'demo-khoi-nghiep-tinh-gon',
            'danh_muc' => 'kinh_te',
            'giang_vien' => 'bao',
            'tieu_de' => 'Khởi nghiệp tinh gọn',
            'cap_do' => 'chuyen_sau',
            'mo_ta' => 'Kiểm chứng ý tưởng kinh doanh bằng sản phẩm khả dụng tối thiểu và vòng lặp xây dựng, đo lường, học hỏi.',
            'gioi_thieu' => [
                'Phương pháp khởi nghiệp tinh gọn được Eric Ries trình bày trong cuốn The Lean Startup xuất bản năm 2011.',
                'Khóa học hướng dẫn cách biến ý tưởng thành giả thuyết, kiểm chứng bằng sản phẩm khả dụng tối thiểu và ra quyết định dựa trên số liệu.',
                'Khóa học phù hợp với người đã nắm kiến thức kinh tế cơ bản.',
            ],
            'chuong' => [
                [
                    'tieu_de' => 'Kiểm chứng ý tưởng',
                    'mo_ta' => 'Từ giả thuyết tới quyết định.',
                    'bai' => [
                        [
                            'tieu_de' => 'Vòng lặp Xây dựng – Đo lường – Học hỏi',
                            'phut' => 20,
                            'noi_dung' => 'Khởi nghiệp tinh gọn xem mỗi ý tưởng kinh doanh là một tập giả thuyết cần kiểm chứng, thay vì một kế hoạch chắc chắn đúng. Trọng tâm của phương pháp là vòng lặp Xây dựng – Đo lường – Học hỏi. Ở bước xây dựng, nhóm làm ra phiên bản đơn giản nhất đủ để thử giả thuyết. Ở bước đo lường, nhóm thu thập dữ liệu về cách khách hàng thực sự sử dụng sản phẩm. Ở bước học hỏi, nhóm so sánh dữ liệu với giả thuyết ban đầu để quyết định bước tiếp theo. Mục tiêu là rút ngắn thời gian đi hết một vòng lặp. Eric Ries gọi kết quả của quá trình này là học hỏi đã được kiểm chứng, tức bài học rút ra từ dữ liệu thật thay vì cảm nhận chủ quan.',
                            'tom_tat' => 'Khởi nghiệp tinh gọn coi ý tưởng kinh doanh là các giả thuyết cần kiểm chứng. Vòng lặp Xây dựng – Đo lường – Học hỏi: làm phiên bản đơn giản nhất để thử giả thuyết, đo hành vi thật của khách hàng, rồi so sánh với giả thuyết để quyết định bước tiếp theo. Mục tiêu là rút ngắn mỗi vòng lặp. Kết quả là học hỏi đã được kiểm chứng bằng dữ liệu thật.',
                        ],
                        [
                            'tieu_de' => 'Sản phẩm khả dụng tối thiểu (MVP)',
                            'phut' => 20,
                            'noi_dung' => 'Sản phẩm khả dụng tối thiểu, viết tắt MVP, là phiên bản sản phẩm có ít tính năng nhất nhưng vẫn đủ để kiểm chứng giả thuyết quan trọng nhất với khách hàng thật. MVP không nhất thiết là phần mềm hoàn chỉnh: đó có thể là một trang giới thiệu để đo số người đăng ký chờ, một video mô tả cách sản phẩm hoạt động, hoặc một dịch vụ làm thủ công phía sau mà khách hàng tưởng là tự động. Khi thiết kế MVP, hãy xác định giả thuyết rủi ro nhất trước, ví dụ khách hàng có sẵn sàng trả tiền hay không. Sau đó chọn chỉ số đo lường cụ thể và ngưỡng thành công trước khi tung ra. Sai lầm thường gặp là thêm quá nhiều tính năng khiến thời gian kiểm chứng kéo dài.',
                            'tom_tat' => 'MVP là phiên bản có ít tính năng nhất nhưng đủ để kiểm chứng giả thuyết quan trọng nhất với khách hàng thật. MVP có thể là trang giới thiệu đo lượt đăng ký, video mô tả cách hoạt động, hoặc dịch vụ làm thủ công phía sau. Xác định giả thuyết rủi ro nhất, chọn chỉ số và ngưỡng thành công trước khi tung ra. Tránh thêm quá nhiều tính năng làm chậm việc kiểm chứng.',
                        ],
                        [
                            'tieu_de' => 'Xoay trục hay kiên trì',
                            'phut' => 20,
                            'noi_dung' => 'Sau mỗi vòng thử nghiệm, nhóm khởi nghiệp phải trả lời câu hỏi: tiếp tục chiến lược hiện tại hay xoay trục. Xoay trục là thay đổi một phần quan trọng của chiến lược, như phân khúc khách hàng, vấn đề cần giải quyết hoặc kênh phân phối, trong khi vẫn giữ lại những gì đã học được. Quyết định nên dựa trên chỉ số hành động như tỷ lệ khách hàng quay lại hay tỷ lệ chuyển đổi theo từng nhóm người dùng, thay vì chỉ số phù phiếm như tổng lượt truy cập, vốn tăng dần theo thời gian mà không nói lên điều gì về hành vi. Nếu các chỉ số then chốt không cải thiện sau nhiều vòng điều chỉnh, đó là tín hiệu nên xoay trục. Ngược lại, khi chỉ số tăng ổn định, nhóm kiên trì và tối ưu sản phẩm.',
                            'tom_tat' => 'Sau mỗi vòng thử, nhóm chọn kiên trì hoặc xoay trục. Xoay trục là đổi một phần quan trọng của chiến lược như phân khúc khách hàng, vấn đề hoặc kênh phân phối mà vẫn giữ bài học cũ. Quyết định dựa vào chỉ số hành động như tỷ lệ quay lại, tỷ lệ chuyển đổi theo nhóm, không dựa vào chỉ số phù phiếm như tổng lượt truy cập. Chỉ số không cải thiện qua nhiều vòng là tín hiệu nên xoay trục.',
                        ],
                    ],
                ],
            ],
        ],
        [
            'slug' => 'demo-quan-tri-du-an-co-ban',
            'danh_muc' => 'kinh_te',
            'giang_vien' => 'khoa',
            'tieu_de' => 'Quản trị dự án cơ bản',
            'cap_do' => 'chuyen_sau',
            'mo_ta' => 'Xác định phạm vi, lập tiến độ bằng sơ đồ Gantt và kiểm soát rủi ro cho một dự án từ đầu đến cuối.',
            'gioi_thieu' => [
                'Dự án là một nỗ lực tạm thời nhằm tạo ra sản phẩm hoặc kết quả duy nhất, có điểm bắt đầu và kết thúc rõ ràng.',
                'Khóa học giới thiệu tam giác ràng buộc, cách chia nhỏ công việc, lập tiến độ và quản lý rủi ro.',
                'Kiến thức áp dụng được cho đồ án tốt nghiệp lẫn dự án thực tế.',
            ],
            'chuong' => [
                [
                    'tieu_de' => 'Lập kế hoạch và kiểm soát',
                    'mo_ta' => 'Phạm vi, tiến độ và rủi ro.',
                    'bai' => [
                        [
                            'tieu_de' => 'Phạm vi, thời gian và chi phí',
                            'phut' => 20,
                            'noi_dung' => 'Theo Viện Quản lý Dự án PMI, dự án là một nỗ lực tạm thời nhằm tạo ra một sản phẩm, dịch vụ hoặc kết quả duy nhất. Tính tạm thời nghĩa là dự án có điểm bắt đầu và kết thúc xác định, khác với công việc vận hành lặp lại hằng ngày. Ba ràng buộc cơ bản của dự án là phạm vi, thời gian và chi phí, thường được biểu diễn thành một tam giác; chất lượng chịu ảnh hưởng bởi cả ba. Khi một cạnh thay đổi, ít nhất một cạnh khác phải điều chỉnh: mở rộng phạm vi thường đòi hỏi thêm thời gian hoặc chi phí. Tình trạng phạm vi phình to dần do liên tục thêm yêu cầu mà không điều chỉnh kế hoạch gọi là scope creep. Vì vậy cần ghi rõ phạm vi và quy trình kiểm soát thay đổi ngay từ đầu.',
                            'tom_tat' => 'Dự án là nỗ lực tạm thời tạo ra kết quả duy nhất, có thời điểm bắt đầu và kết thúc xác định. Tam giác ràng buộc gồm phạm vi, thời gian và chi phí, cùng ảnh hưởng tới chất lượng; một cạnh đổi thì cạnh khác phải điều chỉnh. Scope creep là phạm vi phình to do liên tục thêm yêu cầu mà không điều chỉnh kế hoạch, nên cần ghi rõ phạm vi và kiểm soát thay đổi.',
                        ],
                        [
                            'tieu_de' => 'Cấu trúc phân chia công việc và sơ đồ Gantt',
                            'phut' => 25,
                            'noi_dung' => 'Cấu trúc phân chia công việc, viết tắt WBS, chia toàn bộ phạm vi dự án thành các phần nhỏ dần theo dạng cây, cho tới các gói công việc đủ nhỏ để ước lượng thời gian, chi phí và giao cho một người phụ trách. Quy tắc 100% yêu cầu WBS bao phủ toàn bộ phạm vi, không thiếu và không thừa. Từ các gói công việc, ta xác định thứ tự phụ thuộc, ví dụ phải thiết kế cơ sở dữ liệu xong mới lập trình phần quản lý dữ liệu. Sơ đồ Gantt do Henry Gantt phổ biến vào thập niên 1910, biểu diễn mỗi công việc là một thanh ngang trên trục thời gian, cho thấy ngày bắt đầu, ngày kết thúc và các việc chạy song song. Chuỗi công việc dài nhất quyết định thời gian hoàn thành dự án gọi là đường găng.',
                            'tom_tat' => 'WBS chia phạm vi dự án thành cây công việc, tới các gói công việc đủ nhỏ để ước lượng và giao người phụ trách; quy tắc 100% yêu cầu bao phủ toàn bộ phạm vi, không thiếu không thừa. Xác định thứ tự phụ thuộc giữa các việc. Sơ đồ Gantt biểu diễn công việc bằng thanh ngang trên trục thời gian. Chuỗi việc dài nhất quyết định thời gian hoàn thành gọi là đường găng.',
                        ],
                        [
                            'tieu_de' => 'Quản lý rủi ro dự án',
                            'phut' => 20,
                            'noi_dung' => 'Rủi ro là một sự kiện chưa chắc chắn, nếu xảy ra sẽ ảnh hưởng đến mục tiêu của dự án. Quản lý rủi ro gồm các bước: nhận diện, phân tích, lập kế hoạch ứng phó và theo dõi. Khi phân tích, mỗi rủi ro được đánh giá theo xác suất xảy ra và mức độ tác động; nhân hai yếu tố này giúp xếp hạng ưu tiên. Có bốn chiến lược ứng phó phổ biến với rủi ro tiêu cực: né tránh bằng cách thay đổi kế hoạch để loại bỏ rủi ro; chuyển giao cho bên khác, như mua bảo hiểm hay thuê ngoài; giảm thiểu xác suất hoặc tác động; và chấp nhận, thường kèm một khoản dự phòng. Tất cả được ghi vào sổ đăng ký rủi ro và cập nhật định kỳ trong suốt dự án.',
                            'tom_tat' => 'Rủi ro là sự kiện chưa chắc chắn, nếu xảy ra sẽ ảnh hưởng mục tiêu dự án. Quy trình gồm nhận diện, phân tích, lập kế hoạch ứng phó và theo dõi. Xếp hạng rủi ro theo xác suất nhân tác động. Bốn chiến lược với rủi ro tiêu cực: né tránh, chuyển giao như bảo hiểm hoặc thuê ngoài, giảm thiểu, chấp nhận kèm khoản dự phòng. Ghi vào sổ đăng ký rủi ro và cập nhật định kỳ.',
                        ],
                    ],
                ],
            ],
        ],
    ],
];
