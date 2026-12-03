package com.nongsan.service;

import com.nongsan.dto.ContactRequestDto;
import com.nongsan.dto.NewsDto;
import com.nongsan.dto.ReviewDto;
import com.nongsan.entity.Review;
import com.nongsan.entity.Contact;
import com.nongsan.entity.HotNews;
import com.nongsan.repository.ReviewRepository;
import com.nongsan.repository.ContactRepository;
import com.nongsan.repository.HotNewsRepository;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.stereotype.Service;

import java.util.List;
import java.util.Optional;

@Service
public class CommonService {

    @Autowired
    private HotNewsRepository tinHotRepository;

    @Autowired
    private ContactRepository lienHeRepository;

    @Autowired
    private ReviewRepository danhGiaRepository;

    public NewsDto getHotNews() {
        Optional<HotNews> tin = tinHotRepository.findById(1);
        return tin.map(value -> new NewsDto(value.getMaTin(), value.getNoiDung(), value.getTrangThai())).orElse(null);
    }

    public void saveContact(ContactRequestDto request) {
        Contact lienHe = new Contact();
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
