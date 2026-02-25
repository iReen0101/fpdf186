<?php
require('../fpdf186/fpdf.php');

$id_request = $_GET['id'];

require('./api/config.php');

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// คิวรีข้อมูลที่ตรงกับ id_request
$sql = "
SELECT rq_salary.*, rq_user.*, request.date_time_request, request.id_wish, request.note_wish, request.language_format
FROM rq_salary
JOIN request ON rq_salary.id_request = request.id_request
JOIN rq_user ON request.id_user = rq_user.id_user
WHERE request.id_request = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id_request);
$stmt->execute();
$result = $stmt->get_result();

// ดึงข้อมูล
$row = $result->fetch_assoc();

$pdf = new PDF_Ellipse('P', 'mm', 'A4'); // กำหนดขนาด A4
$pdf->AddPage();
$pdf->AddFont('THSarabun','','THSarabunNew.php'); // เพิ่มฟอนต์ THSarabun ธรรมดา
$pdf->AddFont('THSarabunBold','','THSarabunNew Bold.php'); // เพิ่มฟอนต์ THSarabun Bold

// เริ่มใช้ฟอนต์ Bold
$pdf->SetFont('THSarabunBold','',16);

// คำนวณความกว้างของข้อความแรก
$text1 = iconv('UTF-8', 'cp874', 'แบบคำขอหนังสือรับรอง(ตรวจสอบประวัติตนเองได้ทาง non-HR ยกเว้นลูกจ้างรายวัน/จ้างเหมา)');
$textWidth1 = $pdf->GetStringWidth($text1);

// คำนวณตำแหน่ง X ให้ข้อความแรกอยู่กึ่งกลาง
$pageWidth = $pdf->GetPageWidth();
$x1 = ($pageWidth - $textWidth1) / 2;

// วาดข้อความแรก
$pdf->SetXY($x1, 10);
$pdf->Cell($textWidth1, 10, $text1, 0, 0, 'C');

// วาดเส้นใต้สำหรับข้อความแรก
$y1 = $pdf->GetY() + 7;
$pdf->Line($x1, $y1, $x1 + $textWidth1, $y1);

// ใช้ฟอนต์ธรรมดาสำหรับข้อความถัดไป

// ข้อความกลุ่มงาน
$data_text = iconv('UTF-8', 'cp874//IGNORE' , $row['work_group']);
$pdf->Text(33, $y1 + 10, $data_text);
$text2 = iconv('UTF-8', 'cp874', 'กลุ่มงาน ......................................');
$pdf->SetXY(15, $y1 + 5);
$pdf->Cell(0, 10, $text2, 0, 0, 'L');

$pdf->SetFont('THSarabun','',16);

$date_time_request = $row['date_time_request'];
$date_time_request = strtotime($date_time_request	); // แปลงเป็น timestamp
$request_day = date("d", $date_time_request	);
$request_month = date("m", $date_time_request);
$request_year = 543 + date("Y", $date_time_request);

$start_working = $row['start_working'];
$start_working = strtotime($start_working); // แปลงเป็น timestamp
$start_day = date("d", $start_working);
$start_month = date("m", $start_working); // ได้ค่าตัวเลขเดือน
$start_year = 543 + date("Y", $start_working);
// ได้ค่าตัวเลขเดือน
$thaiMonths = [
    1 => "มกราคม", 
    2 => "กุมภาพันธ์", 
    3 => "มีนาคม", 
    4 => "เมษายน", 
    5 => "พฤษภาคม", 
    6 => "มิถุนายน", 
    7 => "กรกฎาคม", 
    8 => "สิงหาคม", 
    9 => "กันยายน", 
    10 => "ตุลาคม", 
    11 => "พฤศจิกายน", 
    12 => "ธันวาคม"
];

$month_rq = $thaiMonths[(int)$request_month];
$month_start = $thaiMonths[(int)$start_month];


// ข้อความวันที่
$data_text = iconv('UTF-8', 'cp874//IGNORE', $request_day);
$pdf->Text(120, $y1 + 10, $data_text);
$data_text = iconv('UTF-8', 'cp874//IGNORE', $month_rq);
$pdf->Text(137, $y1 + 10, $data_text);
$data_text = iconv('UTF-8', 'cp874//IGNORE', $request_year);
$pdf->Text(170, $y1 + 10, $data_text);
$text3 = iconv('UTF-8', 'cp874', 'วันที่........... เดือน.......................... พ.ศ. ....................');
$textWidth2 = $pdf->GetStringWidth($text3);
$pdf->SetXY($pageWidth - $textWidth2 - 25, $y1 + 5);
$pdf->Cell(0, 10, $text3, 0, 0, 'L');

// ใช้ฟอนต์ Bold สำหรับหัวข้อ
$pdf->SetFont('THSarabunBold','',35);


$language_format = $row['language_format'];
if ($language_format === "ไทย" ){
    $text100 = iconv('UTF-8', 'cp874', '/');
    $pdf->SetXY(29, $y1 + 11);
    $pdf->Cell(0, 10, $text100, 0, 0, 'L');
}else if($language_format === "อังกฤษ" ){
    $text101 = iconv('UTF-8', 'cp874', '/');
    $pdf->SetXY(105, $y1 + 11);
    $pdf->Cell(0, 10, $text101, 0, 0, 'L');
}else{
    $pdf->SetFont('THSarabunBold','',30);
    $pdf->SetTextColor(255,0,0);
    $text102 = iconv('UTF-8', 'cp874', 'ภาษาไม่ถูกต้อง');
    $pdf->SetXY(165, $y1 + 11);
    $pdf->Cell(0, 10, $text102, 0, 0, 'L');
}

$pdf->SetFont('THSarabunBold','',16);
$pdf->SetTextColor(0,0,0);
$text4 = iconv('UTF-8', 'cp874', 'ขอหนังสือรับรองฉบับภาษาไทย');
$pdf->SetXY(34, $y1 + 13);
$pdf->Cell(0, 10, $text4, 0, 0, 'L');

// วงกลมรอบข้อความ "ขอหนังสือรับรองฉบับภาษาไทย"
$circleX4 = 31;
$circleY4 = $y1 + 13 + 5;
$radius4 = 2.5;
$pdf->Ellipse($circleX4, $circleY4, $radius4, $radius4);

// ข้อความ "ขอหนังสือรับรองฉบับภาษาอังกฤษ" ถัดไป
$text5 = iconv('UTF-8', 'cp874', 'ขอหนังสือรับรองฉบับภาษาอังกฤษ');
$pdf->SetXY(110, $y1 + 13);
$pdf->Cell(0, 10, $text5, 0, 0, 'L');

// วงกลมรอบข้อความ "ขอหนังสือรับรองฉบับภาษาอังกฤษ"
$circleX5 = 107;
$circleY5 = $y1 + 13 + 5;
$pdf->Ellipse($circleX5, $circleY5, $radius4, $radius4);

// ข้อความถัดไปกลับไปใช้ฟอนต์ธรรมดา
$pdf->SetFont('THSarabun','',16);

// ข้อมูลบุคคล
$data_text = iconv('UTF-8', 'cp874//IGNORE' , $row['full_name']);
$pdf->Text(75, $y1 + 25, $data_text);
$text6 = iconv('UTF-8', 'cp874', 'ข้าพเจ้า(นาย/นาง/นางสาว) ................................................................................................(เขียนตัวบรรจง)');
$pdf->SetXY(28, $y1 + 21);
$pdf->Cell(0, 10, $text6, 0, 0, 'L');

$data_text = iconv('UTF-8', 'cp874//IGNORE' , $row['position']);
$pdf->Text(34, $y1 + 34, $data_text);
$text7 = iconv('UTF-8', 'cp874', 'ตำแหน่ง ........................................');
$pdf->SetXY(15, $y1 + 29);
$pdf->Cell(0, 10, $text7, 0, 0, 'L');

$data_text = iconv('UTF-8', 'cp874//IGNORE' , $row['department']);
$pdf->Text(83, $y1 + 34, $data_text);
$text8 = iconv('UTF-8', 'cp874', 'ระดับ ........................................');
$pdf->SetXY(70, $y1 + 29);
$pdf->Cell(0, 10, $text8, 0, 0, 'L');

$data_text = iconv('UTF-8', 'cp874//IGNORE' , $row['work_group']);
$pdf->Text(136, $y1 + 34, $data_text);
$text9 = iconv('UTF-8', 'cp874', 'กลุ่มงาน .....................................................');
$pdf->SetXY(120, $y1 + 29);
$pdf->Cell(0, 10, $text9, 0, 0, 'L');

$data_text = iconv('UTF-8', 'cp874//IGNORE' , $start_day);
$pdf->Text(75, $y1 + 42, $data_text);
$text10 = iconv('UTF-8', 'cp874', 'เริ่มรับราชการหรือวันบรรจุ เมื่อวันที่..................');
$pdf->SetXY(15, $y1 + 37);
$pdf->Cell(0, 10, $text10, 0, 0, 'L');

$data_text = iconv('UTF-8', 'cp874//IGNORE' , $month_start);
$pdf->Text(100, $y1 + 42, $data_text);
$text11 = iconv('UTF-8', 'cp874', 'เดือน..............................');
$pdf->SetXY(87, $y1 + 37);
$pdf->Cell(0, 10, $text11, 0, 0, 'L');

$data_text = iconv('UTF-8', 'cp874//IGNORE' , $start_year);
$pdf->Text(135, $y1 + 42, $data_text);
$text12 = iconv('UTF-8', 'cp874', 'พ.ศ. ..............................');
$pdf->SetXY(125, $y1 + 37);
$pdf->Cell(0, 10, $text12, 0, 0, 'L');

// ข้อความประเภทบุคลากร
$pdf->SetFont('THSarabunBold','',16); // ใช้ Bold
$text13 = iconv('UTF-8', 'cp874', 'ประเภทบุคลากร');
$pdf->SetXY(15, $y1 + 45);
$pdf->Cell(0, 10, $text13, 0, 0, 'L');

// ประเภทต่าง ๆ
$pdf->SetFont('THSarabunBold','',35);
$kind_type = $row['kind_type'];
if ($kind_type === "ข้าราชการพลเรือนสามัญ" ){
    $text103 = iconv('UTF-8', 'cp874', '/');
    $pdf->SetXY(20, $y1 + 50);
    $pdf->Cell(0, 10, $text103, 0, 0, 'L');
}else if($kind_type === "ลูกจ้างประจำ" ){
    $text104 = iconv('UTF-8', 'cp874', '/');
    $pdf->SetXY(85, $y1 + 50);
    $pdf->Cell(0, 10, $text104, 0, 0, 'L');
}else if($kind_type === "พนักงานราชการ" ){
    $text106 = iconv('UTF-8', 'cp874', '/');
    $pdf->SetXY(135, $y1 + 50);
    $pdf->Cell(0, 10, $text106, 0, 0, 'L');
}else if($kind_type === "พนักงานกระทรวงสาธารณสุข" ){
    $text107 = iconv('UTF-8', 'cp874', '/');
    $pdf->SetXY(20, $y1 + 57);
    $pdf->Cell(0, 10, $text107, 0, 0, 'L');
}else if($kind_type === "ลูกจ้างชั่วคราวรายเดือน" ){
    $text108 = iconv('UTF-8', 'cp874', '/');
    $pdf->SetXY(85, $y1 + 57);
    $pdf->Cell(0, 10, $text108, 0, 0, 'L');
}else if($kind_type === "ลูกจ้างชั่วคราวรายวัน/จ้างเหมา" ){
    $text109 = iconv('UTF-8', 'cp874', '/');
    $pdf->SetXY(135, $y1 + 57);
    $pdf->Cell(0, 10, $text109, 0, 0, 'L');
}else{
    $pdf->SetFont('THSarabunBold','',30);
    $pdf->SetTextColor(255,0,0);
    $text105 = iconv('UTF-8', 'cp874', 'ประเภทบุคลากรไม่ถูกต้อง');
    $pdf->SetXY(120, $y1 + 45);
    $pdf->Cell(0, 10, $text105, 0, 0, 'L');
}

$pdf->SetFont('THSarabun','',16); // กลับไปใช้ธรรมดา
$pdf->SetTextColor(0,0,0);
$text14 = iconv('UTF-8', 'cp874', 'ข้าราชการพลเรือนสามัญ');
$pdf->SetXY(25, $y1 + 52);
$pdf->Cell(0, 10, $text14, 0, 0, 'L');
$pdf->Ellipse(22, $y1 + 57, $radius4, $radius4);

// ลูกจ้างประจำ
$text15 = iconv('UTF-8', 'cp874', 'ลูกจ้างประจำ');
$pdf->SetXY(90, $y1 + 52);
$pdf->Cell(0, 10, $text15, 0, 0, 'L');
$pdf->Ellipse(87, $y1 + 57, $radius4, $radius4);

// พนักงานราชการ
$text16 = iconv('UTF-8', 'cp874', 'พนักงานราชการ');
$pdf->SetXY(140, $y1 + 52);
$pdf->Cell(0, 10, $text16, 0, 0, 'L');
$pdf->Ellipse(137, $y1 + 57, $radius4, $radius4);

// ลูกจ้างกระทรวง
$text17 = iconv('UTF-8', 'cp874', 'พนักงานกระทรวงสาธารณสุข');
$pdf->SetXY(25, $y1 + 59);
$pdf->Cell(0, 10, $text17, 0, 0, 'L');
$pdf->Ellipse(22, $y1 + 64, $radius4, $radius4);

// ลูกจ้างรายเดือน
$text18 = iconv('UTF-8', 'cp874', 'ลูกจ้างชั่วคราวรายเดือน');
$pdf->SetXY(90, $y1 + 59);
$pdf->Cell(0, 10, $text18, 0, 0, 'L');
$pdf->Ellipse(87, $y1 + 64, $radius4, $radius4);

// ลูกจ้างรายวัน
$text19 = iconv('UTF-8', 'cp874', 'ลูกจ้างชั่วคราวรายวัน/จ้างเหมา');
$pdf->SetXY(140, $y1 + 59);
$pdf->Cell(0, 10, $text19, 0, 0, 'L');
$pdf->Ellipse(137, $y1 + 64, $radius4, $radius4);

$pdf->RoundedRect(15, $y1 + 71, 176, 75, 0, '50', '');
$pdf->SetFont('THSarabunBold','',16);
$text20 = iconv('UTF-8', 'cp874', '(กรุณากรอกข้อมูลให้ถูกต้องครบถ้วน ตามที่ต้องการให้ระบุในหนังสือ)');
$pdf->SetXY(30, $y1 + 71);
$pdf->Cell(0, 10, $text20, 0, 0, 'L');

$pdf->SetFont('THSarabun','',16);
$text21 = iconv('UTF-8', 'cp874', '1. อัตราเงินเดือน/ค่าจ้าง');
$pdf->SetXY(30, $y1 + 78);
$pdf->Cell(0, 10, $text21, 0, 0, 'L');

$data_text = iconv('UTF-8', 'cp874//IGNORE' , $row['salary_rate']);
$pdf->Text(135, $y1 +84, $data_text);
$text22 = iconv('UTF-8', 'cp874', 'เดือนละ..................................บาท');
$pdf->SetXY(110, $y1 + 78);
$pdf->Cell(0, 10, $text22, 0, 0, 'L');

$text23 = iconv('UTF-8', 'cp874', '2. เงินประจำตำแหน่ง');
$pdf->SetXY(30, $y1 + 85);
$pdf->Cell(0, 10, $text23, 0, 0, 'L');

$data_text = iconv('UTF-8', 'cp874//IGNORE' , $row['position_salary']);
$pdf->Text(135, $y1 +91, $data_text);
$text24 = iconv('UTF-8', 'cp874', 'เดือนละ..................................บาท');
$pdf->SetXY(110, $y1 + 85);
$pdf->Cell(0, 10, $text24, 0, 0, 'L');

$text25 = iconv('UTF-8', 'cp874', '3. ค่าตอบแทน(พ.ต.ส.)');
$pdf->SetXY(30, $y1 + 92);
$pdf->Cell(0, 10, $text25, 0, 0, 'L');

$data_text = iconv('UTF-8', 'cp874//IGNORE' , $row['compensation_extra_money']);
$pdf->Text(135, $y1 +98, $data_text);
$text26 = iconv('UTF-8', 'cp874', 'เดือนละ..................................บาท');
$pdf->SetXY(110, $y1 + 92);
$pdf->Cell(0, 10, $text26, 0, 0, 'L');


$text27 = iconv('UTF-8', 'cp874', '4. ค่าตอบแทน(ไม่ทำเวชปฎิบัติ)');
$pdf->SetXY(30, $y1 + 99);
$pdf->Cell(0, 10, $text27, 0, 0, 'L');

$data_text = iconv('UTF-8', 'cp874//IGNORE' , $row['compensation_not_practicing_medicine']);
$pdf->Text(135, $y1 +105, $data_text);
$text28 = iconv('UTF-8', 'cp874', 'เดือนละ..................................บาท');
$pdf->SetXY(110, $y1 + 99);
$pdf->Cell(0, 10, $text28, 0, 0, 'L');

$text29 = iconv('UTF-8', 'cp874', '5. ค่าตอบแทน ฉ.11');
$pdf->SetXY(30, $y1 + 106);
$pdf->Cell(0, 10, $text29, 0, 0, 'L');

$data_text = iconv('UTF-8', 'cp874//IGNORE' , $row['compensation_11']);
$pdf->Text(135, $y1 +112, $data_text);
$text30 = iconv('UTF-8', 'cp874', 'เดือนละ..................................บาท');
$pdf->SetXY(110, $y1 + 106);
$pdf->Cell(0, 10, $text30, 0, 0, 'L');

$text31 = iconv('UTF-8', 'cp874', '6. ค่าตอบแทนปฎิบัติงาน P4P');
$pdf->SetXY(30, $y1 + 113);
$pdf->Cell(0, 10, $text31, 0, 0, 'L');

$data_text = iconv('UTF-8', 'cp874//IGNORE' , $row['compensation_P4P']);
$pdf->Text(135, $y1 +119, $data_text);
$text32 = iconv('UTF-8', 'cp874', 'เดือนละ..................................บาท');
$pdf->SetXY(110, $y1 + 113);
$pdf->Cell(0, 10, $text32, 0, 0, 'L');

$text33 = iconv('UTF-8', 'cp874', '7. ค่าตอบแทนนอกเวลาราชการ(โอที)');
$pdf->SetXY(30, $y1 + 120);
$pdf->Cell(0, 10, $text33, 0, 0, 'L');

$data_text = iconv('UTF-8', 'cp874//IGNORE' , $row['compensation_OT']);
$pdf->Text(135, $y1 +126, $data_text);
$text34 = iconv('UTF-8', 'cp874', 'เดือนละ..................................บาท');
$pdf->SetXY(110, $y1 + 120);
$pdf->Cell(0, 10, $text34, 0, 0, 'L');

$text35 = iconv('UTF-8', 'cp874', '8. อื่นๆ');
$pdf->SetXY(30, $y1 + 127);
$pdf->Cell(0, 10, $text35, 0, 0, 'L');

$data_text = iconv('UTF-8', 'cp874//IGNORE' , $row['other']);
$pdf->Text(135, $y1 +133, $data_text);
$text36 = iconv('UTF-8', 'cp874', 'เดือนละ..................................บาท');
$pdf->SetXY(110, $y1 + 127);
$pdf->Cell(0, 10, $text36, 0, 0, 'L');

$pdf->SetFont('THSarabunBold','',16);
$text37 = iconv('UTF-8', 'cp874', 'รวมทั้งหมด');
$pdf->SetXY(85, $y1 + 136);
$pdf->Cell(0, 10, $text37, 0, 0, 'L');

$data_text = iconv('UTF-8', 'cp874//IGNORE' , $row['total_salary']);
$pdf->Text(135, $y1 +142, $data_text);
$text38 = iconv('UTF-8', 'cp874', 'เดือนละ..................................บาท');
$pdf->SetXY(110, $y1 + 136);
$pdf->Cell(0, 10, $text38, 0, 0, 'L');

$text39 = iconv('UTF-8', 'cp874', 'มีความประสงค์ขอหนังสือรับรองเพื่อ');
$pdf->SetXY(15, $y1 + 146);
$pdf->Cell(0, 10, $text39, 0, 0, 'L');

$pdf->SetFont('THSarabunBold','',35);
$wish = $row['id_wish'];

if ($wish === "W0001" ){
    $text110 = iconv('UTF-8', 'cp874', '/');
    $pdf->SetXY(30, $y1 + 151);
    $pdf->Cell(0, 10, $text110, 0, 0, 'L');
}else if($wish === "W0002" ){
    $text111 = iconv('UTF-8', 'cp874', '/');
    $pdf->SetXY(85, $y1 + 151);
    $pdf->Cell(0, 10, $text111, 0, 0, 'L');
}else if($wish === "W0003" ){
    $text112 = iconv('UTF-8', 'cp874', '/');
    $pdf->SetXY(135, $y1 + 151);
    $pdf->Cell(0, 10, $text112, 0, 0, 'L');
}else if($wish === "W0004" ){
    $text113 = iconv('UTF-8', 'cp874', '/');
    $pdf->SetXY(30, $y1 + 160);
    $pdf->Cell(0, 10, $text113, 0, 0, 'L');
    
    $pdf->SetFont('THSarabun','',16); // กลับไปใช้ธรรมดา
    $pdf->SetTextColor(0,0,0);
    $data_text = iconv('UTF-8', 'cp874//IGNORE' , $row['note_wish']);
    $pdf->Text(98, $y1 +167, $data_text);

}else if($wish === "W0005" ){
    $text114 = iconv('UTF-8', 'cp874', '/');
    $pdf->SetXY(30, $y1 + 169);
    $pdf->Cell(0, 10, $text114, 0, 0, 'L');

    $pdf->SetFont('THSarabun','',16); // กลับไปใช้ธรรมดา
    $pdf->SetTextColor(0,0,0);
    $data_text = iconv('UTF-8', 'cp874//IGNORE' , $row['note_wish']);
    $pdf->Text(88, $y1 +176, $data_text);

}else if($wish === "W0006" ){
    $text115 = iconv('UTF-8', 'cp874', '/');
    $pdf->SetXY(30, $y1 + 178);
    $pdf->Cell(0, 10, $text115, 0, 0, 'L');

    $pdf->SetFont('THSarabun','',16); // กลับไปใช้ธรรมดา
    $pdf->SetTextColor(0,0,0);
    $data_text = iconv('UTF-8', 'cp874//IGNORE' , $row['note_wish']);
    $pdf->Text(62, $y1 +185, $data_text);

}else{
    $pdf->SetFont('THSarabunBold','',30);
    $pdf->SetTextColor(255,0,0);
    $text116 = iconv('UTF-8', 'cp874', 'ความประสงค์ขอหนังสือรับรองไม่ถูกต้อง');
    $pdf->SetXY(88, $y1 + 167);
    $pdf->Cell(0, 10, $text116, 0, 0, 'L');
}

$pdf->SetFont('THSarabun','',16); // กลับไปใช้ธรรมดา
$pdf->SetTextColor(0,0,0);

$text40 = iconv('UTF-8', 'cp874', 'ค้ำประกันบุคคล');
$pdf->SetXY(35, $y1 + 153);
$pdf->Cell(0, 10, $text40, 0, 0, 'L');
$pdf->Ellipse(32, $y1 + 158, $radius4, $radius4);

$text41 = iconv('UTF-8', 'cp874', 'ขอสินเชื่อเงินสด');
$pdf->SetXY(90, $y1 + 153);
$pdf->Cell(0, 10, $text41, 0, 0, 'L');
$pdf->Ellipse(87, $y1 + 158, $radius4, $radius4);

$text42 = iconv('UTF-8', 'cp874', 'ขอหนังสือรับรองการผ่านงาน');
$pdf->SetXY(140, $y1 + 153);
$pdf->Cell(0, 10, $text42, 0, 0, 'L');
$pdf->Ellipse(137, $y1 + 158, $radius4, $radius4);

$text43 = iconv('UTF-8', 'cp874', 'ขอสินเชื่อเพื่อที่อยู่อาศัยกับธนาคาร (ระบุ) ........................................................................................');
$pdf->SetXY(35, $y1 + 162);
$pdf->Cell(0, 10, $text43, 0, 0, 'L');
$pdf->Ellipse(32, $y1 + 167, $radius4, $radius4);

$text44 = iconv('UTF-8', 'cp874', 'สมัครบัตรเครดิตกับธนาคาร (ระบุ) ....................................................................................................');
$pdf->SetXY(35, $y1 + 171);
$pdf->Cell(0, 10, $text44, 0, 0, 'L');
$pdf->Ellipse(32, $y1 + 176, $radius4, $radius4);

$text45 = iconv('UTF-8', 'cp874', 'อื่นๆ (โปรดระบุ) ....................................................................................................');
$pdf->SetXY(35, $y1 + 180);
$pdf->Cell(0, 10, $text45, 0, 0, 'L');
$pdf->Ellipse(32, $y1 + 185, $radius4, $radius4);



$pdf->RoundedRect(15, $y1 + 193, 90, 30, 0, '50', '');

$data_text = iconv('UTF-8', 'cp874//IGNORE' , $row['full_name']);
$pdf->Text(30, $y1 +205, $data_text);
$text46 = iconv('UTF-8', 'cp874', 'ลงชื่อ..................................................................ผู้ยื่นคำขอ ');
$pdf->SetXY(15, $y1 + 200);
$pdf->Cell(0, 10, $text46, 0, 0, 'L');

$data_text = iconv('UTF-8', 'cp874//IGNORE' , $row['tel']);
$pdf->Text(35, $y1 +215, $data_text);
$text47 = iconv('UTF-8', 'cp874', 'เบอร์ภายใน.................................................................. ');
$pdf->SetXY(15, $y1 + 210);
$pdf->Cell(0, 10, $text47, 0, 0, 'L');


$pdf->RoundedRect(15, $y1 + 223, 90, 30, 0, '50', '');

$text48 = iconv('UTF-8', 'cp874', 'ลงชื่อ..................................................................หัวหน้างาน ');
$pdf->SetXY(15, $y1 + 230);
$pdf->Cell(0, 10, $text48, 0, 0, 'L');

$text49 = iconv('UTF-8', 'cp874', '(................................................................) ');
$pdf->SetXY(23, $y1 + 240);
$pdf->Cell(0, 10, $text49, 0, 0, 'L');


$pdf->RoundedRect(105, $y1 + 193, 90, 60, 0, '50', '');

$text50 = iconv('UTF-8', 'cp874', 'เรียน ผู้อำนวยการโรงพยาบาลหาดใหญ่');
$pdf->SetXY(110, $y1 + 192);
$pdf->Cell(0, 10, $text50, 0, 0, 'L');

$text51 = iconv('UTF-8', 'cp874', '- ได้ตรวจสอบรายละเอียดแล้ว');
$pdf->SetXY(110, $y1 + 200);
$pdf->Cell(0, 10, $text51, 0, 0, 'L');

$text52 = iconv('UTF-8', 'cp874', '- เห็นควรออกหนังสือรับรองได้');
$pdf->SetXY(110, $y1 + 210);
$pdf->Cell(0, 10, $text52, 0, 0, 'L');

$text53 = iconv('UTF-8', 'cp874', 'ลงชื่อ .......................................................');
$pdf->SetXY(115, $y1 + 224);
$pdf->Cell(0, 10, $text53, 0, 0, 'L');

$text54 = iconv('UTF-8', 'cp874', '(นางสาวพิชญา แป้นทอง)');
$pdf->SetXY(127, $y1 + 232);
$pdf->Cell(0, 10, $text54, 0, 0, 'L');

$text55 = iconv('UTF-8', 'cp874', 'ตำแหน่ง นักทรัพยากรบุคคลชำนาญการ');
$pdf->SetXY(117, $y1 + 240);
$pdf->Cell(0, 10, $text55, 0, 0, 'L');




$pdf->SetFont('THSarabun','',14);









$pdf->Output();
?>