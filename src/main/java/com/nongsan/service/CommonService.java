package com.nongsan.service;

import com.nongsan.dto.ContactRequestDto;
import com.nongsan.dto.NewsDto;
import com.nongsan.dto.ReviewDto;
import com.nongsan.entity.DanhGia;
import com.nongsan.entity.LienHe;
import com.nongsan.entity.TinHot;
import com.nongsan.repository.DanhGiaRepository;
import com.nongsan.repository.LienHeRepository;
import com.nongsan.repository.TinHotRepository;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.stereotype.Service;

import java.util.List;
import java.util.Optional;

@Service
public class CommonService {

    @Autowired
    private TinHotRepository tinHotRepository;

    @Autowired
    private LienHeRepository lienHeRepository;

    @Autowired
    private DanhGiaRepository danhGiaRepository;

    public NewsDto getHotNews() {
        Optional<TinHot> tin = tinHotRepository.findById(1);
        return tin.map(value -> new NewsDto(value.getMaTin(), value.getNoiDung(), value.getTrangThai())).orElse(null);
    }

    public void saveContact(ContactRequestDto request) {
        LienHe lienHe = new LienHe();
        lienHe.setHoTen(request.hoTen());
        lienHe.setEmail(request.email());
        lienHe.setChuDe(request.chuDe());
        lienHe.setNoiDung(request.noiDung());
        lienHe.setMaND(request.maND());
        lienHeRepository.save(lienHe);
    }

    public List<ReviewDto> getAllReviews() {
        return danhGiaRepository.findAllByOrderByNgayDGDesc().stream()
                .map(review -> new ReviewDto(
                        review.getMaDG(),
                        review.getMaNS(),
                        review.getSoSao(),
                        review.getNoiDung(),
                        review.getNgayDG(),
                        review.getNguoiMua() != null ? review.getNguoiMua().getHoTen() : null
                ))
                .toList();
    }
}
